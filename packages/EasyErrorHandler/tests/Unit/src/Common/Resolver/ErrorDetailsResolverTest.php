<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Common\Resolver;

use EonX\EasyErrorHandler\Common\Resolver\ErrorDetailsResolver;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use EonX\EasyErrorHandler\Tests\Stub\Logger\LoggerStub;
use EonX\EasyErrorHandler\Tests\Stub\Translator\TranslatorStub;
use EonX\EasyErrorHandler\Tests\Unit\AbstractUnitTestCase;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use Throwable;

final class ErrorDetailsResolverTest extends AbstractUnitTestCase
{
    /**
     * @see testResolveExtendedDetails
     */
    public static function provideResolveExtendedDetailsData(): iterable
    {
        yield 'simple' => [
            'throwable' => new Exception(),
            'assertions' => null,
            'maxDepth' => null,
        ];

        yield 'max depth 0 so no previous' => [
            'throwable' => new Exception('message', 0, new Exception()),
            'assertions' => static function (array $details): void {
                self::assertNull($details['previous_1'] ?? null);
            },
            'maxDepth' => 0,
        ];

        yield 'max depth -1 so infinite' => [
            'throwable' => self::createExceptionChain(100),
            'assertions' => static function (array $details): void {
                self::assertNotNull($details['previous_1'] ?? null);
            },
            'maxDepth' => -1,
        ];

        yield 'previous has no trace' => [
            'throwable' => new Exception('message', 0, new Exception()),
            'assertions' => static function (array $details): void {
                self::assertArrayHasKey('trace', $details);
                self::assertArrayHasKey('previous_1', $details);
                self::assertArrayNotHasKey('trace', $details['previous_1']);
            },
            'maxDepth' => null,
        ];

        yield 'all previous in root level' => [
            'throwable' => self::createExceptionChain(2),
            'assertions' => static function (array $details): void {
                self::assertNotNull($details['previous_1'] ?? null);
                self::assertNotNull($details['previous_2'] ?? null);
            },
            'maxDepth' => null,
        ];
    }

    public function testResetClearsInternalMessages(): void
    {
        $translator = new TranslatorStub();
        $errorDetailsResolver = new ErrorDetailsResolver(new NullLogger(), $translator, true);
        $throwable = new BaseExceptionStub('some.message');

        $errorDetailsResolver->resolveInternalMessage($throwable);
        $errorDetailsResolver->resolveInternalMessage($throwable);
        $translationsBeforeReset = $translator->getTranslatedMessages();
        $errorDetailsResolver->reset();
        $errorDetailsResolver->resolveInternalMessage($throwable);

        $expectedTranslation = ['message' => 'some.message', 'parameters' => [], 'locale' => 'en'];
        self::assertSame([$expectedTranslation], $translationsBeforeReset);
        self::assertSame([$expectedTranslation, $expectedTranslation], $translator->getTranslatedMessages());
    }

    #[DataProvider('provideResolveExtendedDetailsData')]
    public function testResolveExtendedDetails(
        Throwable $throwable,
        ?callable $assertions = null,
        ?int $maxDepth = null,
    ): void {
        $errorDetailsResolver = new ErrorDetailsResolver(new NullLogger(), new TranslatorStub());
        $details = $errorDetailsResolver->resolveExtendedDetails($throwable, $maxDepth);

        self::assertSame($throwable->getCode(), $details['code']);
        self::assertSame($throwable::class, $details['class']);
        self::assertSame($throwable->getFile(), $details['file']);
        self::assertSame($throwable->getLine(), $details['line']);
        self::assertSame($throwable->getMessage(), $details['message']);

        if ($assertions !== null) {
            $assertions($details);
        }
    }

    public function testResolveExtendedDetailsStopsOnCircularReference(): void
    {
        $first = new Exception('Some first message');
        $second = new Exception('Some second message', 0, $first);
        self::setPrivatePropertyValue($first, 'previous', $second);
        $logger = new LoggerStub();
        $errorDetailsResolver = new ErrorDetailsResolver($logger, new TranslatorStub());

        $details = $errorDetailsResolver->resolveExtendedDetails($second, -1);

        self::assertSame('Some first message', $details['previous_1']['message']);
        self::assertArrayNotHasKey('previous_2', $details);
        $records = $logger->getRecords();
        self::assertCount(1, $records);
        self::assertSame('info', $records[0]['level']);
        self::assertSame('Circular reference detected in throwable chain', $records[0]['message']);
        self::assertSame('Some second message', $records[0]['context']['exception']['message']);
    }

    private static function createExceptionChain(int $max, ?int $current = null, ?Throwable $previous = null): Throwable
    {
        $current ??= 0;
        $previous ??= new Exception();

        if ($max === $current) {
            return $previous;
        }

        return self::createExceptionChain($max, $current + 1, new Exception('message', 0, $previous));
    }
}
