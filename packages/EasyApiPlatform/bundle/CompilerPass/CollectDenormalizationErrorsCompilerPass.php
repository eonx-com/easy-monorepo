<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Bundle\CompilerPass;

use EonX\EasyApiPlatform\EasyErrorHandler\Provider\ApiPlatformErrorResponseBuilderProvider;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class CollectDenormalizationErrorsCompilerPass implements CompilerPassInterface
{
    private const string API_PLATFORM_DEFAULTS_PARAM = 'api_platform.defaults';

    public function process(ContainerBuilder $container): void
    {
        if (
            $container->hasDefinition(ApiPlatformErrorResponseBuilderProvider::class) === false
            || $container->hasParameter(self::API_PLATFORM_DEFAULTS_PARAM) === false
        ) {
            return;
        }

        $defaults = $container->getParameter(self::API_PLATFORM_DEFAULTS_PARAM);

        if (\is_array($defaults) === false) {
            return;
        }

        $denormalizationContext = $defaults['denormalization_context'] ?? [];

        if (\is_array($denormalizationContext) === false) {
            return;
        }

        $denormalizationContext[DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS] ??= true;
        $defaults['denormalization_context'] = $denormalizationContext;

        $container->setParameter(self::API_PLATFORM_DEFAULTS_PARAM, $defaults);
    }
}
