<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\Serializer\Exception\NotNormalizableValueException;

/**
 * @see \EonX\EasyApiPlatform\Tests\Application\EasyErrorHandler\Builder\CustomSerializerExceptionErrorResponseBuilderTest::testItBuildsViolationForPathOfException
 */
return App::config([
    'easy_api_platform' => [
        'easy_error_handler' => [
            'custom_serializer_exceptions' => [
                [
                    'class' => NotNormalizableValueException::class,
                    'message_pattern' => '/Some other message/',
                    'violation_message' => 'violations.invalid_enum',
                ],
                [
                    'class' => NotNormalizableValueException::class,
                    'message_pattern' => '/Failed to parse time string/',
                    'violation_message' => 'violations.invalid_datetime',
                ],
            ],
        ],
    ],
]);
