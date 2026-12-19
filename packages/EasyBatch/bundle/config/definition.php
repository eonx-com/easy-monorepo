<?php
declare(strict_types=1);

use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Common\ValueObject\BatchItem;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->stringNode('batch_class')
                ->info('Class of the batch objects that the batch factory creates.')
                ->defaultValue(Batch::class)
            ->end()
            ->stringNode('batch_table')
                ->info('Database table that stores the batches.')
                ->defaultValue('easy_batches')
            ->end()
            ->stringNode('batch_item_class')
                ->info('Class of the batch item objects that the batch item factory creates.')
                ->defaultValue(BatchItem::class)
            ->end()
            ->integerNode('batch_item_per_page')
                ->info('Number of batch items loaded from the database per page when batch items are iterated.')
                ->defaultValue(15)
            ->end()
            ->stringNode('batch_item_table')
                ->info('Database table that stores the batch items.')
                ->defaultValue('easy_batch_items')
            ->end()
            ->stringNode('date_time_format')
                ->info('Format of the dates that are stored for batches and batch items.')
                ->defaultValue('Y-m-d H:i:s.u')
            ->end()
            ->floatNode('lock_ttl')
                ->info('TTL in seconds of the lock on a batch item while it is processed. '
                    . 'When null, the EasyLock default TTL applies.')
                ->defaultNull()
            ->end()
            ->arrayNode('signing_secret')
                ->info(
                    'Secret used to sign batch item messages, defaults to the "kernel.secret" parameter. '
                    . 'List several to rotate it: the first one signs, all of them verify.'
                )
                ->acceptAndWrap(['string'])
                ->performNoDeepMerging()
                ->stringPrototype()->cannotBeEmpty()->end()
            ->end()
            ->booleanNode('allow_unsigned_messages')
                ->isRequired()
                ->info(
                    'Accept stored batch item messages without a signature, written before 7.0. '
                    . 'Set it to true while such batch items are left to process, false otherwise.'
                )
            ->end()
        ->end();
};
