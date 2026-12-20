<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Unit\Bundle;

use EonX\EasyApiPlatform\Bugsnag\Ignorer\ApiPlatformBugsnagExceptionIgnorer;
use EonX\EasyApiPlatform\Bundle\EasyApiPlatformBundle;
use EonX\EasyApiPlatform\EasyErrorHandler\Provider\ApiPlatformErrorResponseBuilderProvider;
use EonX\EasyApiPlatform\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Config\Definition\Configuration;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class EasyApiPlatformBundleTest extends AbstractUnitTestCase
{
    public function testLoadExtensionWithoutReportExceptionsToBugsnagOption(): void
    {
        $bundle = new EasyApiPlatformBundle();
        $builder = new ContainerBuilder();
        $builder->setParameter('kernel.bundles', ['EasyErrorHandlerBundle' => 'EasyErrorHandlerBundle']);
        $config = new Processor()
            ->processConfiguration(new Configuration($bundle, $builder, 'easy_api_platform'), []);
        unset($config['easy_error_handler']['report_exceptions_to_bugsnag']);
        $instanceof = [];
        $configurator = new ContainerConfigurator(
            $builder,
            new PhpFileLoader($builder, new FileLocator($bundle->getPath())),
            $instanceof,
            $bundle->getPath(),
            $bundle->getPath() . '/EasyApiPlatformBundle.php'
        );

        $bundle->loadExtension($config, $configurator, $builder);

        self::assertTrue($builder->hasDefinition(ApiPlatformErrorResponseBuilderProvider::class));
        self::assertFalse($builder->hasDefinition(ApiPlatformBugsnagExceptionIgnorer::class));
    }
}
