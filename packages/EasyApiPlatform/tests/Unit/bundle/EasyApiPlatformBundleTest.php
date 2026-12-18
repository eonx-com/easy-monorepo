<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Unit\Bundle;

use EonX\EasyApiPlatform\Bundle\EasyApiPlatformBundle;
use EonX\EasyApiPlatform\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\DependencyInjection\ParameterBag\EnvPlaceholderParameterBag;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class EasyApiPlatformBundleTest extends AbstractUnitTestCase
{
    /**
     * @see testPrependExtensionCollectsDenormalizationErrorsOnlyWhenEasyErrorHandlerIsEnabled
     */
    public static function provideEasyApiPlatformConfigs(): iterable
    {
        yield 'No config' => [
            'configs' => [],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Empty config' => [
            'configs' => [[]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Shorthand true' => [
            'configs' => [['easy_error_handler' => true]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Shorthand null' => [
            'configs' => [['easy_error_handler' => null]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Array without enabled key' => [
            'configs' => [['easy_error_handler' => []]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Enabled key true' => [
            'configs' => [['easy_error_handler' => ['enabled' => true]]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Shorthand false' => [
            'configs' => [['easy_error_handler' => false]],
            'expectedCollectDenormalizationErrors' => false,
        ];
        yield 'Enabled key false' => [
            'configs' => [['easy_error_handler' => ['enabled' => false]]],
            'expectedCollectDenormalizationErrors' => false,
        ];
        yield 'Enabled key null' => [
            'configs' => [['easy_error_handler' => ['enabled' => null]]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Enabled key parameter with false value' => [
            'configs' => [['easy_error_handler' => ['enabled' => '%app.easy_error_handler_enabled%']]],
            'expectedCollectDenormalizationErrors' => false,
        ];
        yield 'Shorthand parameter with false value' => [
            'configs' => [['easy_error_handler' => '%app.easy_error_handler_enabled%']],
            'expectedCollectDenormalizationErrors' => false,
        ];
        yield 'Enabled key parameter with false value next to an unknown parameter' => [
            'configs' => [
                [
                    'easy_error_handler' => [
                        'enabled' => '%app.easy_error_handler_enabled%',
                        'validation_error_code' => '%app.unknown%',
                    ],
                ],
            ],
            'expectedCollectDenormalizationErrors' => false,
        ];
        yield 'Shorthand parameter with null value' => [
            'configs' => [['easy_error_handler' => '%app.null%']],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Shorthand parameter with enabled key false' => [
            'configs' => [['easy_error_handler' => '%app.enabled_key_false%']],
            'expectedCollectDenormalizationErrors' => false,
        ];
        yield 'Shorthand false kept by a later parameter with an array without enabled key' => [
            'configs' => [['easy_error_handler' => false], ['easy_error_handler' => '%app.empty_array%']],
            'expectedCollectDenormalizationErrors' => false,
        ];
        yield 'Enabled key env placeholder with false value' => [
            'configs' => [['easy_error_handler' => ['enabled' => '%env(bool:EASY_ERROR_HANDLER_DISABLED)%']]],
            'expectedCollectDenormalizationErrors' => self::isEnabledEnvResolvedAtCompileTime() === false,
        ];
        yield 'Shorthand parameter with enabled key env placeholder with false value' => [
            'configs' => [['easy_error_handler' => '%app.enabled_key_env_false%']],
            'expectedCollectDenormalizationErrors' => self::isEnabledEnvResolvedAtCompileTime() === false,
        ];
        yield 'Enabled key env placeholder with true value' => [
            'configs' => [['easy_error_handler' => ['enabled' => '%env(bool:EASY_ERROR_HANDLER_ENABLED)%']]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Enabled key env placeholder with invalid value' => [
            'configs' => [['easy_error_handler' => ['enabled' => '%env(int:EASY_ERROR_HANDLER_INVALID)%']]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Enabled key env placeholder without value' => [
            'configs' => [['easy_error_handler' => ['enabled' => '%env(bool:EASY_ERROR_HANDLER_UNKNOWN)%']]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Enabled key unknown parameter' => [
            'configs' => [['easy_error_handler' => ['enabled' => '%app.unknown%']]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Shorthand false in one of several configs' => [
            'configs' => [[], ['easy_error_handler' => false]],
            'expectedCollectDenormalizationErrors' => false,
        ];
        yield 'Shorthand false overridden by a later shorthand true' => [
            'configs' => [['easy_error_handler' => false], ['easy_error_handler' => true]],
            'expectedCollectDenormalizationErrors' => true,
        ];
        yield 'Shorthand true overridden by a later enabled key false' => [
            'configs' => [['easy_error_handler' => true], ['easy_error_handler' => ['enabled' => false]]],
            'expectedCollectDenormalizationErrors' => false,
        ];
        yield 'Enabled key false kept by a later array without enabled key' => [
            'configs' => [['easy_error_handler' => ['enabled' => false]], ['easy_error_handler' => []]],
            'expectedCollectDenormalizationErrors' => false,
        ];
    }

    #[DataProvider('provideEasyApiPlatformConfigs')]
    public function testPrependExtensionCollectsDenormalizationErrorsOnlyWhenEasyErrorHandlerIsEnabled(
        array $configs,
        bool $expectedCollectDenormalizationErrors,
    ): void {
        $builder = self::prependExtension($configs);

        $collectDenormalizationErrorsConfig = [
            'defaults' => [
                'denormalization_context' => [
                    DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true,
                ],
            ],
        ];
        self::assertSame(
            $expectedCollectDenormalizationErrors,
            \in_array($collectDenormalizationErrorsConfig, $builder->getExtensionConfig('api_platform'), true)
        );
    }

    public function testPrependExtensionDoesNotAddEnvPlaceholdersToContainer(): void
    {
        $builder = self::prependExtension([
            ['easy_error_handler' => ['enabled' => '%env(bool:EASY_ERROR_HANDLER_DISABLED)%']],
        ]);

        $parameterBag = $builder->getParameterBag();
        self::assertInstanceOf(EnvPlaceholderParameterBag::class, $parameterBag);
        self::assertSame([], $parameterBag->getEnvPlaceholders());
    }

    private static function isEnabledEnvResolvedAtCompileTime(): bool
    {
        return \method_exists(ContainerBuilder::class, 'setExtensionConfig');
    }

    private static function prependExtension(array $configs): ContainerBuilder
    {
        $builder = new ContainerBuilder();
        $builder->setParameter('kernel.bundles', ['EasyErrorHandlerBundle' => 'EasyErrorHandlerBundle']);
        $builder->setParameter('app.easy_error_handler_enabled', false);
        $builder->setParameter('app.null', null);
        $builder->setParameter('app.enabled_key_false', ['enabled' => false]);
        $builder->setParameter('app.empty_array', []);
        $builder->setParameter('app.enabled_key_env_false', ['enabled' => '%env(bool:EASY_ERROR_HANDLER_DISABLED)%']);
        $builder->setParameter('env(EASY_ERROR_HANDLER_DISABLED)', 'false');
        $builder->setParameter('env(EASY_ERROR_HANDLER_ENABLED)', 'true');
        $builder->setParameter('env(EASY_ERROR_HANDLER_INVALID)', 'invalid');
        $bundle = new EasyApiPlatformBundle();
        /** @var \Symfony\Component\DependencyInjection\Extension\ExtensionInterface $extension */
        $extension = $bundle->getContainerExtension();
        $builder->registerExtension($extension);
        foreach ($configs as $config) {
            $builder->loadFromExtension('easy_api_platform', $config);
        }
        $instanceof = [];
        $containerConfigurator = new ContainerConfigurator(
            $builder,
            new PhpFileLoader($builder, new FileLocator()),
            $instanceof,
            __DIR__,
            __FILE__
        );

        $bundle->prependExtension($containerConfigurator, $builder);

        return $builder;
    }
}
