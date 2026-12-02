<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLock\Tests\Stub\Sender\SenderStub;
use Symfony\Component\DependencyInjection\ServiceLocator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('easy_lock', [
        'messenger' => [
            'middleware' => [
                'lock_contention_retry' => [
                    'enabled' => true,
                    'max_retries' => 5,
                    'delay' => 2000,
                    'multiplier' => 3,
                    'max_delay' => 60000,
                    'jitter' => 0,
                ],
            ],
        ],
    ]);

    $services = $containerConfigurator->services();
    $services->set('messenger.transport.async', SenderStub::class);

    // Symfony Messenger of FrameworkBundle registers this locator in an application
    $services
        ->set('messenger.receiver_locator', ServiceLocator::class)
        ->args([[
            'async' => service('messenger.transport.async'),
            'messenger.transport.async' => service('messenger.transport.async'),
        ]])
        ->tag('container.service_locator');
};
