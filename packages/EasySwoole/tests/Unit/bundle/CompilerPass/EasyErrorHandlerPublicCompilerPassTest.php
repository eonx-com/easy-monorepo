<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandler;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasySwoole\Bundle\CompilerPass\EasyErrorHandlerPublicCompilerPass;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class EasyErrorHandlerPublicCompilerPassTest extends AbstractUnitTestCase
{
    public function testItMakesAliasPublic(): void
    {
        $container = new ContainerBuilder();
        $container->register(ErrorHandler::class);
        $container->setAlias(ErrorHandlerInterface::class, ErrorHandler::class)
            ->setPublic(false);

        new EasyErrorHandlerPublicCompilerPass()
            ->process($container);

        self::assertTrue($container->getAlias(ErrorHandlerInterface::class)->isPublic());
        self::assertFalse($container->getDefinition(ErrorHandler::class)->isPublic());
    }

    public function testItMakesDefinitionPublic(): void
    {
        $container = new ContainerBuilder();
        $container->register(ErrorHandlerInterface::class, ErrorHandler::class);

        new EasyErrorHandlerPublicCompilerPass()
            ->process($container);

        self::assertTrue($container->getDefinition(ErrorHandlerInterface::class)->isPublic());
    }
}
