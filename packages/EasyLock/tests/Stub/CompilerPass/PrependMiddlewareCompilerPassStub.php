<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Stub\CompilerPass;

use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final readonly class PrependMiddlewareCompilerPassStub implements CompilerPassInterface
{
    public function __construct(
        private IteratorArgument $middleware,
        private string $middlewareId,
    ) {}

    public function process(ContainerBuilder $container): void
    {
        $this->middleware->setValues([new Reference($this->middlewareId), ...$this->middleware->getValues()]);
    }
}
