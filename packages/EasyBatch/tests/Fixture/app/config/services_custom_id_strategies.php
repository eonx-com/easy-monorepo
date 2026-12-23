<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyBatch\Bundle\Enum\ConfigServiceId;
use EonX\EasyBatch\Tests\Fixture\App\Strategy\FixedIdStrategy;

/**
 * @see \EonX\EasyBatch\Tests\Application\Bundle\EasyBatchBundleTest
 */
return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set(ConfigServiceId::BatchIdStrategy->value, FixedIdStrategy::class)
        ->arg('$id', 'some-batch-id')
        ->set(ConfigServiceId::BatchItemIdStrategy->value, FixedIdStrategy::class)
        ->arg('$id', 'some-batch-item-id');
};
