<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyAsync\Tests\Unit\Messenger\Listener\ClosePersistentConnectionListenerTest::testIdleTimeStartsAgainAfterWorkerProcessedMessage
 */
return App::config([
    'easy_async' => [
        'doctrine' => [
            'close_persistent_connections' => [
                'max_idle_time' => 0.5,
            ],
        ],
    ],
]);
