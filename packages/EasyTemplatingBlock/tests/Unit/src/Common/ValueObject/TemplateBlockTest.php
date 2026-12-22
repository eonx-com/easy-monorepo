<?php
declare(strict_types=1);

namespace EonX\EasyTemplatingBlock\Tests\Unit\Common\ValueObject;

use EonX\EasyTemplatingBlock\Common\ValueObject\TemplateBlock;
use EonX\EasyTemplatingBlock\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class TemplateBlockTest extends AbstractUnitTestCase
{
    /**
     * @see testGetTemplateContextSucceeds
     */
    public static function provideContexts(): iterable
    {
        yield 'No context and no template context' => [
            'context' => null,
            'templateContext' => null,
            'expectedResult' => null,
        ];

        yield 'Context only' => [
            'context' => [
                'name' => 'Nathan',
            ],
            'templateContext' => null,
            'expectedResult' => [
                'name' => 'Nathan',
            ],
        ];

        yield 'Template context only' => [
            'context' => null,
            'templateContext' => [
                'name' => 'Pavel',
            ],
            'expectedResult' => [
                'name' => 'Pavel',
            ],
        ];

        yield 'Template context overrides context' => [
            'context' => [
                'company' => 'EonX',
                'name' => 'Nathan',
            ],
            'templateContext' => [
                'name' => 'Pavel',
            ],
            'expectedResult' => [
                'company' => 'EonX',
                'name' => 'Pavel',
            ],
        ];
    }

    #[DataProvider('provideContexts')]
    public function testGetTemplateContextSucceeds(
        ?array $context,
        ?array $templateContext,
        ?array $expectedResult,
    ): void {
        $sut = TemplateBlock::create('greeting', 'greeting.html.twig', $templateContext)
            ->setContext($context);

        $result = $sut->getTemplateContext();

        self::assertSame($expectedResult, $result);
    }
}
