<?php
declare(strict_types=1);

namespace EonX\EasyTemplatingBlock\Tests\Application\Twig\Renderer;

use EonX\EasyTemplatingBlock\Common\Renderer\TemplatingEventRendererInterface;
use EonX\EasyTemplatingBlock\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyTemplatingBlock\Twig\Exception\UnableToRenderBlockException;
use EonX\EasyTest\Common\Trait\ExceptionTrait;
use Twig\Error\LoaderError;

final class TwigBlockRendererTest extends AbstractApplicationTestCase
{
    use ExceptionTrait;

    public function testRenderBlockKeepsTwigExceptionAsPreviousOne(): void
    {
        $sut = self::getService(TemplatingEventRendererInterface::class);

        $this->safeCall(static fn(): string => $sut->renderEvent('page_with_missing_template'));

        $this->assertThrownException(UnableToRenderBlockException::class, 0, LoaderError::class);
    }

    public function testRenderBlockThrowsExceptionWhenTemplateDoesNotExist(): void
    {
        $sut = self::getService(TemplatingEventRendererInterface::class);
        $this->expectException(UnableToRenderBlockException::class);
        $this->expectExceptionMessage('Unable to find template "missing.html.twig"');

        $sut->renderEvent('page_with_missing_template');
    }
}
