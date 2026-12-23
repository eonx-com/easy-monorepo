<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Common\Builder;

use EonX\EasyErrorHandler\Common\Builder\CodeErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Builder\ErrorResponseBuilderInterface;
use EonX\EasyErrorHandler\Common\Builder\ExtendedExceptionErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Builder\HttpExceptionErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Builder\MessageErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Builder\StatusCodeErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Builder\SubCodeErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Builder\TimeErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Builder\UserMessageErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Builder\ViolationsErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Resolver\ErrorDetailsResolver;
use EonX\EasyErrorHandler\Tests\Stub\Translator\TranslatorStub;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class ErrorResponseBuilderTest extends TestCase
{
    /**
     * @see testGetPriority
     */
    public static function provideGetPriorityData(): iterable
    {
        $translator = new TranslatorStub();
        $errorDetailsResolver = new ErrorDetailsResolver(new NullLogger(), $translator);

        yield 'Code' => [new CodeErrorResponseBuilder('some-key', 5)];
        yield 'Extended exception' => [
            new ExtendedExceptionErrorResponseBuilder($errorDetailsResolver, $translator, [], 'some-key', 5),
        ];
        yield 'HTTP exception' => [new HttpExceptionErrorResponseBuilder(null, 5)];
        yield 'Message' => [new MessageErrorResponseBuilder($translator, 'some-key', 5)];
        yield 'Status code' => [new StatusCodeErrorResponseBuilder(null, 5)];
        yield 'Sub code' => [new SubCodeErrorResponseBuilder('some-key', 5)];
        yield 'Time' => [new TimeErrorResponseBuilder('some-key', 5)];
        yield 'User message' => [new UserMessageErrorResponseBuilder($translator, 'some-key', 5)];
        yield 'Violations' => [new ViolationsErrorResponseBuilder('some-key', 5)];
    }

    #[DataProvider('provideGetPriorityData')]
    public function testGetPriority(ErrorResponseBuilderInterface $sut): void
    {
        $result = $sut->getPriority();

        self::assertSame(5, $result);
    }
}
