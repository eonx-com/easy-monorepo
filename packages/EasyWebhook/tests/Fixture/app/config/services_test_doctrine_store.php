<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyWebhook\Common\Store\ResultStoreInterface;
use EonX\EasyWebhook\Common\Store\StoreInterface;
use EonX\EasyWebhook\Doctrine\Store\DoctrineDbalResultStore;
use EonX\EasyWebhook\Doctrine\Store\DoctrineDbalStore;
use EonX\EasyWebhook\Tests\Fixture\App\Store\PageSizeRecordingStore;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(ResultStoreInterface::class, DoctrineDbalResultStore::class);

    $services->set(DoctrineDbalStore::class);

    $services->set(StoreInterface::class, PageSizeRecordingStore::class)
        ->public();
};
