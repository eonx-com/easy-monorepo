<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyTemplatingBlock\Common\Renderer\TemplatingEventRendererInterface;
use EonX\EasyTemplatingBlock\Tests\Fixture\App\Provider\PageBlockProvider;
use EonX\EasyTemplatingBlock\Tests\Fixture\App\Renderer\DividerBlockRenderer;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(PageBlockProvider::class);

    $services->set(DividerBlockRenderer::class);

    $services->alias('test.templating_event_renderer', TemplatingEventRendererInterface::class)
        ->public();
};
