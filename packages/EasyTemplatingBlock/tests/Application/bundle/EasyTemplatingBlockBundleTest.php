<?php
declare(strict_types=1);

namespace EonX\EasyTemplatingBlock\Tests\Application\Bundle;

use EonX\EasyTemplatingBlock\Common\Exception\NoRendererFoundForBlockException;
use EonX\EasyTemplatingBlock\Common\Renderer\TemplatingEventRendererInterface;
use EonX\EasyTemplatingBlock\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

final class EasyTemplatingBlockBundleTest extends AbstractApplicationTestCase
{
    /**
     * @see testBootKernelThrowsExceptionWhenOptionIsNotBoolean
     */
    public static function provideNotBooleanOptions(): iterable
    {
        yield 'is_debug' => [
            'environment' => 'test_invalid_is_debug',
            'option' => 'is_debug',
        ];

        yield 'use_twig' => [
            'environment' => 'test_invalid_use_twig',
            'option' => 'use_twig',
        ];
    }

    #[DataProvider('provideNotBooleanOptions')]
    public function testBootKernelThrowsExceptionWhenOptionIsNotBoolean(string $environment, string $option): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf(
            'Invalid type for path "easy_templating_block.%s". Expected "bool", but got "string".',
            $option
        ));

        self::bootKernel([
            'environment' => $environment,
        ]);
    }

    public function testCustomProviderAndRendererAreAutoconfigured(): void
    {
        self::bootKernel([
            'environment' => 'test_debug_disabled',
        ]);
        $sut = self::getService(TemplatingEventRendererInterface::class);

        $result = $sut->renderEvent('page_divider');

        self::assertSame('<hr>', $result);
    }

    #[WithEnvironmentVariable('APP_DEBUG', 'false')]
    public function testDebugCommentsAreNotRenderedByDefaultWhenAppDebugIsFalse(): void
    {
        $sut = self::getService(TemplatingEventRendererInterface::class);

        $result = $sut->renderEvent('page_footer');

        self::assertSame('<footer>EonX</footer>', $result);
    }

    #[WithEnvironmentVariable('APP_DEBUG', 'true')]
    public function testDebugCommentsAreNotRenderedWhenIsDebugIsFalse(): void
    {
        self::bootKernel([
            'environment' => 'test_debug_disabled',
        ]);
        $sut = self::getService(TemplatingEventRendererInterface::class);

        $result = $sut->renderEvent('page_footer');

        self::assertSame('<footer>EonX</footer>', $result);
    }

    #[WithEnvironmentVariable('APP_DEBUG', 'true')]
    public function testDebugCommentsAreRenderedByDefaultWhenAppDebugIsTrue(): void
    {
        $sut = self::getService(TemplatingEventRendererInterface::class);

        $result = $sut->renderEvent('page_footer');

        self::assertSame(
            <<<'HTML'
                <!-- BEGIN BLOCK | event: "page_footer", block: "copyright", priority: 0 -->
                <footer>EonX</footer>
                <!-- END BLOCK | event: "page_footer", block: "copyright" -->
                HTML,
            $result
        );
    }

    public function testTemplateBlockIsNotSupportedWhenTwigIsDisabled(): void
    {
        self::bootKernel([
            'environment' => 'test_twig_disabled',
        ]);
        $sut = self::getService(TemplatingEventRendererInterface::class);
        $this->expectException(NoRendererFoundForBlockException::class);
        $this->expectExceptionMessage(
            'No renderer found for block EonX\EasyTemplatingBlock\Common\ValueObject\TemplateBlock with name "greeting"'
        );

        $sut->renderEvent('page_header');
    }

    #[WithEnvironmentVariable('APP_DEBUG', 'false')]
    public function testTextBlockIsRenderedWhenTwigIsDisabled(): void
    {
        self::bootKernel([
            'environment' => 'test_twig_disabled',
        ]);
        $sut = self::getService(TemplatingEventRendererInterface::class);

        $result = $sut->renderEvent('page_footer');

        self::assertSame('<footer>EonX</footer>', $result);
    }
}
