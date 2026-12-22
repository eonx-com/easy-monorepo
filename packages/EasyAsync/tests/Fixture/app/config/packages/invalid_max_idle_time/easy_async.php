<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyAsync\Tests\Unit\Bundle\EasyAsyncBundleConfigTest::testContainerIsNotBuiltWithInvalidMaxIdleTime
 */
return App::config([
    'easy_async' => [
        'doctrine' => [
            'close_persistent_connections' => [
                'max_idle_time' => 'some-invalid-time',
            ],
        ],
    ],
]);
