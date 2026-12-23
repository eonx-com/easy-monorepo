<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Laravel;

use EonX\EasyErrorHandler\Bugsnag\Ignorer\BugsnagExceptionIgnorerInterface;
use EonX\EasyErrorHandler\Bugsnag\Provider\BugsnagErrorReporterProvider;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use Monolog\Level;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\InvalidArgumentException;
use RuntimeException;

final class EasyErrorHandlerServiceProviderTest extends AbstractLaravelTestCase
{
    use PrivatePropertyAccessTrait;

    private const string THRESHOLD_ENV = 'EASY_ERROR_HANDLER_EASY_BUGSNAG_THRESHOLD';

    protected function tearDown(): void
    {
        \putenv(self::THRESHOLD_ENV);

        parent::tearDown();
    }

    /**
     * @see testBugsnagThreshold
     */
    public static function provideBugsnagThresholdData(): iterable
    {
        yield 'Not set' => [
            'threshold' => null,
            'expectedThreshold' => null,
        ];

        yield 'Empty string' => [
            'threshold' => '',
            'expectedThreshold' => null,
        ];

        yield 'Level name in lowercase' => [
            'threshold' => 'error',
            'expectedThreshold' => Level::Error,
        ];

        yield 'Level name in uppercase' => [
            'threshold' => 'WARNING',
            'expectedThreshold' => Level::Warning,
        ];

        yield 'Level case' => [
            'threshold' => Level::Critical,
            'expectedThreshold' => Level::Critical,
        ];
    }

    public function testBugsnagExceptionIgnorerWithoutIgnoredExceptions(): void
    {
        $app = $this->getApplication([
            'easy-error-handler' => [
                'bugsnag' => [
                    'threshold' => null,
                ],
            ],
        ]);

        $ignorer = $app->make(BugsnagExceptionIgnorerInterface::class);

        self::assertFalse($ignorer->shouldIgnore(new RuntimeException('message')));
    }

    #[DataProvider('provideBugsnagThresholdData')]
    public function testBugsnagThreshold(Level|string|null $threshold, ?Level $expectedThreshold): void
    {
        $app = $this->getApplication([
            'easy-error-handler' => [
                'bugsnag' => [
                    'threshold' => $threshold,
                ],
            ],
        ]);

        $provider = $app->make(BugsnagErrorReporterProvider::class);

        self::assertSame($expectedThreshold, self::getPrivatePropertyValue($provider, 'threshold'));
    }

    public function testBugsnagThresholdFromEnv(): void
    {
        \putenv(self::THRESHOLD_ENV . '=warning');
        $app = $this->getApplication();

        $provider = $app->make(BugsnagErrorReporterProvider::class);

        self::assertSame(Level::Warning, self::getPrivatePropertyValue($provider, 'threshold'));
    }

    public function testBugsnagThresholdThrowsExceptionOnUnknownLevel(): void
    {
        $app = $this->getApplication([
            'easy-error-handler' => [
                'bugsnag' => [
                    'threshold' => 'foo',
                ],
            ],
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Level "foo" is not defined');

        $app->make(BugsnagErrorReporterProvider::class);
    }
}
