<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyBatch\Messenger\Middleware\DispatchBatchMiddleware;
use EonX\EasyBatch\Messenger\Middleware\ProcessBatchItemMiddleware;

/**
 * @see \EonX\EasyBatch\Tests\Application\Bundle\EasyBatchBundleTest
 */
return App::config([
    'framework' => [
        'messenger' => [
            'buses' => [
                'messenger.bus.default' => [
                    'middleware' => [DispatchBatchMiddleware::class, ProcessBatchItemMiddleware::class],
                ],
            ],
        ],
    ],
]);
