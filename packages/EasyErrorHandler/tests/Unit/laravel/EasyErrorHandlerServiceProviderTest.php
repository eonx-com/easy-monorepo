<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Laravel;

use EonX\EasyErrorHandler\Bugsnag\Provider\BugsnagErrorReporterProvider;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use Monolog\Level;
use PHPUnit\Framework\Attributes\DataProvider;

final class EasyErrorHandlerServiceProviderTest extends AbstractLaravelTestCase
{
    use PrivatePropertyAccessTrait;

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
}
