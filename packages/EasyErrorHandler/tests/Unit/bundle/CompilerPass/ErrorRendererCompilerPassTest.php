<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyErrorHandler\Bundle\CompilerPass\ErrorRendererCompilerPass;
use EonX\EasyErrorHandler\Common\ErrorRenderer\TranslateInternalErrorMessageErrorRenderer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ErrorRendererCompilerPassTest extends TestCase
{
    public function testProcessDoesNothingWithoutErrorRenderer(): void
    {
        $container = new ContainerBuilder();

        new ErrorRendererCompilerPass()
            ->process($container);

        self::assertFalse($container->hasDefinition(TranslateInternalErrorMessageErrorRenderer::class));
    }
}
