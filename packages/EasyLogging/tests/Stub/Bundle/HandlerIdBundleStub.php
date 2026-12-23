<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Stub\Bundle;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class HandlerIdBundleStub extends AbstractBundle
{
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('handler_id_bundle.handler_id', 'some-handler');
    }
}
