<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Fixture\App\CompilerPass;

use EonX\EasyAsync\Tests\Fixture\App\Middleware\CountManagedEntitiesMiddleware;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final class PrependMiddlewareCompilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        /** @var \Symfony\Component\DependencyInjection\Argument\IteratorArgument $middleware */
        $middleware = $container->findDefinition('messenger.default_bus')
            ->getArgument(0);

        $middleware->setValues([new Reference(CountManagedEntitiesMiddleware::class), ...$middleware->getValues()]);
    }
}
