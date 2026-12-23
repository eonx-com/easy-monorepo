<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Configurator;

use EonX\EasyBugsnag\Common\Configurator\AppNameClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\AwsEcsFargateClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\ClientConfiguratorInterface;
use EonX\EasyBugsnag\Common\Configurator\SessionTrackingClientConfigurator;
use EonX\EasyBugsnag\Common\Resolver\DefaultAppNameResolver;
use EonX\EasyBugsnag\Laravel\Configurators\SessionTrackingClientConfigurator as LaravelSessionTrackingConfigurator;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class AbstractClientConfiguratorTest extends TestCase
{
    /**
     * @see testGetPriority
     */
    public static function providePriorityData(): iterable
    {
        $appNameResolver = new DefaultAppNameResolver('SOME_APP_NAME');

        yield 'app name, default priority' => [new AppNameClientConfigurator($appNameResolver), 0];

        yield 'app name' => [new AppNameClientConfigurator($appNameResolver, 5), 5];

        yield 'aws ecs fargate' => [new AwsEcsFargateClientConfigurator('some-filename', priority: 5), 5];

        yield 'session tracking' => [new SessionTrackingClientConfigurator(new ArrayAdapter(), priority: 5), 5];

        yield 'laravel session tracking' => [
            new LaravelSessionTrackingConfigurator(new Repository(new ArrayStore()), 60, 5),
            5,
        ];
    }

    #[DataProvider('providePriorityData')]
    public function testGetPriority(ClientConfiguratorInterface $configurator, int $expectedPriority): void
    {
        $priority = $configurator->getPriority();

        self::assertSame($expectedPriority, $priority);
    }
}
