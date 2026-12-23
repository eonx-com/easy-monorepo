<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyBatch\Bundle\Enum\ConfigServiceId;
use EonX\EasyBatch\Tests\Fixture\App\Transformer\CustomBatchItemTransformer;

/**
 * @see \EonX\EasyBatch\Tests\Application\Bundle\EasyBatchBundleTest
 */
return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set(ConfigServiceId::BatchItemTransformer->value, CustomBatchItemTransformer::class);
};
