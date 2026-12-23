<?php
declare(strict_types=1);

namespace EonX\EasyTemplatingBlock\Tests\Unit\Common\Renderer;

use EonX\EasyTemplatingBlock\Common\Exception\NoRendererFoundForBlockException;
use EonX\EasyTemplatingBlock\Common\Provider\ArrayTemplatingBlockProvider;
use EonX\EasyTemplatingBlock\Common\Renderer\TemplatingEventRenderer;
use EonX\EasyTemplatingBlock\Common\Renderer\TextBlockRenderer;
use EonX\EasyTemplatingBlock\Common\ValueObject\TemplateBlock;
use EonX\EasyTemplatingBlock\Common\ValueObject\TextBlock;
use EonX\EasyTemplatingBlock\Tests\Stub\Renderer\BlockNameRendererStub;
use EonX\EasyTemplatingBlock\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyTemplatingBlock\Twig\Renderer\TwigBlockRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TemplatingEventRendererTest extends AbstractUnitTestCase
{
    /**
     * @see testRenderEventPassesContextToBlock
     */
    public static function provideContexts(): iterable
    {
        yield 'No context' => [
            'blockContext' => null,
            'eventContext' => null,
            'expectedResult' => 'Hello nobody from nowhere!',
        ];

        yield 'Block context only' => [
            'blockContext' => [
                'name' => 'Nathan',
            ],
            'eventContext' => null,
            'expectedResult' => 'Hello Nathan from nowhere!',
        ];

        yield 'Event context only' => [
            'blockContext' => null,
            'eventContext' => [
                'name' => 'Pavel',
            ],
            'expectedResult' => 'Hello Pavel from nowhere!',
        ];

        yield 'Event context overrides block context' => [
            'blockContext' => [
                'company' => 'EonX',
                'name' => 'Nathan',
            ],
            'eventContext' => [
                'name' => 'Pavel',
            ],
            'expectedResult' => 'Hello Pavel from EonX!',
        ];
    }

    /**
     * @see testRenderEvent
     */
    public static function provideRenderEventData(): iterable
    {
        yield 'No block for event' => [
            [
                'my-event' => '',
            ],
            null,
            [
                new ArrayTemplatingBlockProvider([]),
            ],
        ];

        yield 'Simple text block' => [
            [
                'my-event' => 'my event text',
            ],
            null,
            [
                new ArrayTemplatingBlockProvider([
                    'my-event' => [
                        TextBlock::create('my-text-block', 'my event text'),
                    ],
                ]),
            ],
        ];

        yield 'Blocks of two events' => [
            [
                'my-event' => 'my event text',
                'other-event' => 'other event text',
            ],
            null,
            [
                new ArrayTemplatingBlockProvider([
                    'my-event' => [
                        TextBlock::create('my-text-block', 'my event text'),
                    ],
                    'other-event' => [
                        TextBlock::create('other-text-block', 'other event text'),
                    ],
                ]),
            ],
        ];

        yield 'Provider of another class is skipped' => [
            [
                'my-event' => 'my event text',
            ],
            null,
            [
                new stdClass(),
                new ArrayTemplatingBlockProvider([
                    'my-event' => [
                        TextBlock::create('my-text-block', 'my event text'),
                    ],
                ]),
            ],
        ];

        yield 'Renderer of another class is skipped' => [
            [
                'my-event' => 'my event text',
            ],
            null,
            [
                new ArrayTemplatingBlockProvider([
                    'my-event' => [
                        TextBlock::create('my-text-block', 'my event text'),
                    ],
                ]),
            ],
            [
                new stdClass(),
                new TextBlockRenderer(),
            ],
        ];

        yield 'Multiple simple blocks' => [
            [
                'my-event' => "text\ntext",
            ],
            null,
            [
                new ArrayTemplatingBlockProvider([
                    'my-event' => [
                        new TextBlock('my-text-block-1')
                            ->setContents('text'),
                        new TextBlock('my-text-block-1')
                            ->setContents('text'),
                    ],
                ]),
            ],
        ];
    }

    /**
     * @see testRenderEventUsesRendererWithLowestPriority
     */
    public static function provideRendererPriorities(): iterable
    {
        yield 'Custom renderer has lower priority' => [
            'priority' => -1,
            'expectedResult' => 'my-text-block',
        ];

        yield 'Custom renderer has higher priority' => [
            'priority' => 1,
            'expectedResult' => 'text',
        ];
    }

    /**
     * @param \EonX\EasyTemplatingBlock\Common\Provider\TemplatingBlockProviderInterface[] $providers
     * @param \EonX\EasyTemplatingBlock\Common\Renderer\TemplatingBlockRendererInterface[]|null $renderers
     */
    #[DataProvider('provideRenderEventData')]
    public function testRenderEvent(
        array $events,
        ?array $context,
        array $providers,
        ?array $renderers = null,
        ?bool $isDebug = null,
    ): void {
        $renderers ??= [new TextBlockRenderer()];
        $eventRenderer = new TemplatingEventRenderer($providers, $renderers, $isDebug ?? false);

        foreach ($events as $event => $expectedRendered) {
            $rendered = $eventRenderer->renderEvent($event, $context);

            self::assertEquals($expectedRendered, $rendered);
        }
    }

    public function testRenderEventAddsDebugCommentsByDefault(): void
    {
        $block = TextBlock::create('my-text-block', 'text')
            ->setPriority(10);
        $sut = new TemplatingEventRenderer(
            [
                new ArrayTemplatingBlockProvider([
                    'my-event' => [$block],
                ]),
            ],
            [new TextBlockRenderer()]
        );

        $result = $sut->renderEvent('my-event');

        self::assertSame(
            <<<'HTML'
                <!-- BEGIN BLOCK | event: "my-event", block: "my-text-block", priority: 10 -->
                text
                <!-- END BLOCK | event: "my-event", block: "my-text-block" -->
                HTML,
            $result
        );
    }

    #[DataProvider('provideContexts')]
    public function testRenderEventPassesContextToBlock(
        ?array $blockContext,
        ?array $eventContext,
        string $expectedResult,
    ): void {
        $block = TemplateBlock::create('greeting', 'greeting')
            ->setContext($blockContext);
        $twig = new Environment(new ArrayLoader([
            'greeting' => "Hello {{ name|default('nobody') }} from {{ company|default('nowhere') }}!",
        ]));
        $sut = new TemplatingEventRenderer(
            [
                new ArrayTemplatingBlockProvider([
                    'my-event' => [$block],
                ]),
            ],
            [new TwigBlockRenderer($twig)],
            false
        );

        $result = $sut->renderEvent('my-event', $eventContext);

        self::assertSame($expectedResult, $result);
    }

    public function testRenderEventRendersBlocksWithLowerPriorityFirst(): void
    {
        $sut = new TemplatingEventRenderer(
            [
                new ArrayTemplatingBlockProvider([
                    'my-event' => [
                        TextBlock::create('third', 'third')
                            ->setPriority(10),
                        TextBlock::create('second', 'second'),
                    ],
                ]),
                new ArrayTemplatingBlockProvider([
                    'my-event' => [
                        TextBlock::create('first', 'first')
                            ->setPriority(-10),
                    ],
                ]),
            ],
            [new TextBlockRenderer()],
            false
        );

        $result = $sut->renderEvent('my-event');

        self::assertSame("first\nsecond\nthird", $result);
    }

    public function testRenderEventThrowsExceptionWhenBlockIsNotSupported(): void
    {
        $sut = new TemplatingEventRenderer(
            [
                new ArrayTemplatingBlockProvider([
                    'my-event' => [TemplateBlock::create('greeting', 'greeting.html.twig')],
                ]),
            ],
            [new TextBlockRenderer()]
        );
        $this->expectException(NoRendererFoundForBlockException::class);
        $this->expectExceptionMessage(
            'No renderer found for block EonX\EasyTemplatingBlock\Common\ValueObject\TemplateBlock with name "greeting"'
        );

        $sut->renderEvent('my-event');
    }

    public function testRenderEventUsesContextOfEachCall(): void
    {
        $twig = new Environment(new ArrayLoader([
            'greeting' => 'Hello {{ name }}!',
        ]));
        $sut = new TemplatingEventRenderer(
            [
                new ArrayTemplatingBlockProvider([
                    'my-event' => [TemplateBlock::create('greeting', 'greeting')],
                ]),
            ],
            [new TwigBlockRenderer($twig)],
            false
        );

        $firstResult = $sut->renderEvent('my-event', [
            'name' => 'Nathan',
        ]);
        $secondResult = $sut->renderEvent('my-event', [
            'name' => 'Pavel',
        ]);

        self::assertSame('Hello Nathan!', $firstResult);
        self::assertSame('Hello Pavel!', $secondResult);
    }

    #[DataProvider('provideRendererPriorities')]
    public function testRenderEventUsesRendererWithLowestPriority(int $priority, string $expectedResult): void
    {
        $sut = new TemplatingEventRenderer(
            [
                new ArrayTemplatingBlockProvider([
                    'my-event' => [TextBlock::create('my-text-block', 'text')],
                ]),
            ],
            [new TextBlockRenderer(), new BlockNameRendererStub($priority)],
            false
        );

        $result = $sut->renderEvent('my-event');

        self::assertSame($expectedResult, $result);
    }
}
