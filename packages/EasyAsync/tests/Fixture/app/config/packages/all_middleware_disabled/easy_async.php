<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyAsync\Tests\Unit\Bundle\EasyAsyncBundleConfigTest::testBusHandlesMessageWhenEachMiddlewareIsDisabled
 */
return App::config([
    'easy_async' => [
        'messenger' => [
            'middleware' => [
                'doctrine_managers_clear' => [
                    'enabled' => false,
                ],
                'doctrine_managers_sanity_check' => [
                    'enabled' => false,
                ],
            ],
        ],
    ],
]);
