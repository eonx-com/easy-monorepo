<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Bugsnag\Configurator;

use EonX\EasyBugsnag\Common\Configurator\ClientConfiguratorInterface;
use EonX\EasyErrorHandler\Bugsnag\Configurator\ErrorDetailsClientConfigurator;
use EonX\EasyErrorHandler\Bugsnag\Configurator\SeverityClientConfigurator;
use EonX\EasyErrorHandler\Bugsnag\Configurator\UnhandledClientConfigurator;
use EonX\EasyErrorHandler\Common\Resolver\ErrorDetailsResolver;
use EonX\EasyErrorHandler\Common\Resolver\ErrorLogLevelResolver;
use EonX\EasyErrorHandler\Tests\Stub\Translator\TranslatorStub;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class ClientConfiguratorTest extends TestCase
{
    /**
     * @see testGetPriority
     */
    public static function provideGetPriorityData(): iterable
    {
        yield 'Error details' => [
            new ErrorDetailsClientConfigurator(new ErrorDetailsResolver(new NullLogger(), new TranslatorStub()), 5),
        ];
        yield 'Severity' => [new SeverityClientConfigurator(new ErrorLogLevelResolver(), 5)];
        yield 'Unhandled' => [new UnhandledClientConfigurator(null, 5)];
    }

    #[DataProvider('provideGetPriorityData')]
    public function testGetPriority(ClientConfiguratorInterface $sut): void
    {
        $result = $sut->getPriority();

        self::assertSame(5, $result);
    }
}
