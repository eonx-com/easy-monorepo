<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLock\Tests\Stub\Sender\SenderStub;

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

    $containerConfigurator->services()
        ->set('messenger.transport.async', SenderStub::class)
        ->tag('messenger.receiver', ['alias' => 'async']);
};
