<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * @see \EonX\EasyApiPlatform\Tests\Application\EasyErrorHandler\Builder\CustomSerializerExceptionErrorResponseBuilderTest::testItBuildsViolationForPathOfException
 */
return App::config([
    'api_platform' => [
        'defaults' => [
            'denormalization_context' => [
                DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => false,
            ],
        ],
    ],
]);
