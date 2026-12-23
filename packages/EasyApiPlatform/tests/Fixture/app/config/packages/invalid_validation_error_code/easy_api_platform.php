<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyApiPlatform\Tests\Application\Bundle\EasyApiPlatformBundleTest::testItFailsWhenValidationErrorCodeIsInvalid
 */
return App::config([
    'easy_api_platform' => [
        'easy_error_handler' => [
            'validation_error_code' => 1.5,
        ],
    ],
]);
