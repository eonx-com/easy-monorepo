<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyBatch\Tests\Fixture\App\Listener\ReplaceBatchObjectListener;

/**
 * @see \EonX\EasyBatch\Tests\Application\Bundle\EasyBatchBundleTest
 */
return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set(ReplaceBatchObjectListener::class)
        ->autoconfigure();
};
