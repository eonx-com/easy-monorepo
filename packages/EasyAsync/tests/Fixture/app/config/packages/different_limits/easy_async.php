<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyAsync\Tests\Unit\Bundle\EasyAsyncBundleConfigTest::testMessagesLimitIsReachedWhenTimeLimitIsNotReached
 */
return App::config([
    'easy_async' => [
        'messenger' => [
            'worker' => [
                'stop_on_messages_limit' => [
                    'enabled' => true,
                    'max_messages' => 2,
                    'min_messages' => 2,
                ],
                'stop_on_time_limit' => [
                    'enabled' => true,
                    'max_time' => 1_000_000_000,
                    'min_time' => 1_000_000_000,
                ],
            ],
        ],
    ],
]);
