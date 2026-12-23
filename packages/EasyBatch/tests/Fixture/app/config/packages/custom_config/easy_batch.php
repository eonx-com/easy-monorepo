<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyBatch\Tests\Application\Bundle\EasyBatchBundleTest
 */
return App::config([
    'easy_batch' => [
        'batch_item_per_page' => 2,
        'batch_item_table' => 'some_batch_items',
        'batch_table' => 'some_batches',
        'date_time_format' => 'Y-m-d H:i',
        'lock_ttl' => 12.5,
    ],
]);
