<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyBatch\Tests\Application\Messenger\Middleware\ProcessBatchItemMiddlewareTest
 */
return App::config([
    'framework' => [
        'messenger' => [
            'buses' => [
                'messenger.bus.default' => [
                    'default_middleware' => [
                        'allow_no_handlers' => true,
                        'enabled' => true,
                    ],
                ],
            ],
        ],
    ],
]);
