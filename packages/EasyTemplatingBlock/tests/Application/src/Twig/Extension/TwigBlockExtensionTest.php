<?php
declare(strict_types=1);

namespace EonX\EasyTemplatingBlock\Tests\Application\Twig\Extension;

use EonX\EasyTemplatingBlock\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Twig\Environment;

final class TwigBlockExtensionTest extends AbstractApplicationTestCase
{
    /**
     * @see testRenderTemplatingEventFunctionSucceeds
     */
    public static function provideTemplates(): iterable
    {
        yield 'Event without blocks' => [
            'template' => "<main>{{ render_templating_event('page_without_blocks') }}</main>",
            'expectedResult' => '<main></main>',
        ];

        yield 'Text block' => [
            'template' => "<main>{{ render_templating_event('page_footer') }}</main>",
            'expectedResult' => '<main><footer>EonX</footer></main>',
        ];

        yield 'Object of another class and text block' => [
            'template' => "<main>{{ render_templating_event('page_sidebar') }}</main>",
            'expectedResult' => '<main><nav>Links</nav></main>',
        ];

        yield 'Text block with context' => [
            'template' => "<main>{{ render_templating_event('page_title', {title: 'Home'}) }}</main>",
            'expectedResult' => '<main>Home</main>',
        ];

        yield 'Template block without context' => [
            'template' => "<main>{{ render_templating_event('page_header') }}</main>",
            'expectedResult' => "<main><span>Hello EonX!</span>\n</main>",
        ];

        yield 'Template block with context' => [
            'template' => "<main>{{ render_templating_event('page_header', {name: '<Nathan>'}) }}</main>",
            'expectedResult' => "<main><span>Hello &lt;Nathan&gt;!</span>\n</main>",
        ];
    }

    #[DataProvider('provideTemplates')]
    public function testRenderTemplatingEventFunctionSucceeds(string $template, string $expectedResult): void
    {
        self::bootKernel([
            'environment' => 'test_debug_disabled',
        ]);
        $sut = self::getService(Environment::class);

        $result = $sut->createTemplate($template)
            ->render();

        self::assertSame($expectedResult, $result);
    }
}
