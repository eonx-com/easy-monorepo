<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyTemplatingBlock\Common\Provider\ArrayTemplatingBlockProvider;
use EonX\EasyTemplatingBlock\Common\Renderer\TemplatingEventRendererInterface;
use EonX\EasyTemplatingBlock\Common\ValueObject\TextBlock;
use EonX\EasyTemplatingBlock\Tests\Fixture\App\Provider\PageBlockProvider;
use EonX\EasyTemplatingBlock\Tests\Fixture\App\Renderer\DividerBlockRenderer;
use stdClass;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(ArrayTemplatingBlockProvider::class)
        ->arg('$blocks', [
            'page_sidebar' => [
                inline_service(stdClass::class),
                inline_service(TextBlock::class)
                    ->arg('$name', 'links')
                    ->call('setContents', ['<nav>Links</nav>']),
            ],
        ]);

    $services->set(PageBlockProvider::class);

    $services->set(DividerBlockRenderer::class);

    $services->alias('test.templating_event_renderer', TemplatingEventRendererInterface::class)
        ->public();
};
