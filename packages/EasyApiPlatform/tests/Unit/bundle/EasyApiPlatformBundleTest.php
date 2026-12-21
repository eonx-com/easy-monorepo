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
    public function testLoadExtensionWithReportExceptionsToBugsnagDisabled(): void
    {
        $config = self::processConfiguration([
            ['easy_error_handler' => ['report_exceptions_to_bugsnag' => false]],
        ]);

        $builder = self::loadExtension($config);

        self::assertTrue($builder->hasDefinition(ApiPlatformBugsnagExceptionIgnorer::class));
    }

    public function testLoadExtensionWithoutReportExceptionsToBugsnagOption(): void
    {
        $config = self::processConfiguration([]);
        unset($config['easy_error_handler']['report_exceptions_to_bugsnag']);

        $builder = self::loadExtension($config);

        self::assertTrue($builder->hasDefinition(ApiPlatformErrorResponseBuilderProvider::class));
        self::assertFalse($builder->hasDefinition(ApiPlatformBugsnagExceptionIgnorer::class));
    }

    private static function createContainerBuilder(): ContainerBuilder
    {
        $builder = new ContainerBuilder();
        $builder->setParameter('kernel.bundles', ['EasyErrorHandlerBundle' => 'EasyErrorHandlerBundle']);

        return $builder;
    }

    private static function loadExtension(array $config): ContainerBuilder
    {
        $bundle = new EasyApiPlatformBundle();
        $builder = self::createContainerBuilder();
        $file = $bundle->getPath() . '/EasyApiPlatformBundle.php';
        $instanceof = [];
        $configurator = new ContainerConfigurator(
            $builder,
            new PhpFileLoader($builder, new FileLocator($bundle->getPath())),
            $instanceof,
            $file,
            $file
        );

        $bundle->loadExtension($config, $configurator, $builder);

        return $builder;
    }

    private static function processConfiguration(array $configs): array
    {
        $configuration = new Configuration(
            new EasyApiPlatformBundle(),
            self::createContainerBuilder(),
            'easy_api_platform'
        );

        return new Processor()
            ->processConfiguration($configuration, $configs);
    }
}
