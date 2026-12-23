<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Application\Bundle;

use EonX\EasyDecision\ExpressionLanguage\ExpressionLanguageInterface;
use EonX\EasyDecision\Factory\DecisionFactoryInterface;
use EonX\EasyDecision\Tests\Application\AbstractApplicationTestCase;

final class EasyDecisionBundleTest extends AbstractApplicationTestCase
{
    public function testItAddsRulesToDecisions(): void
    {
        $decisionFactory = self::getService(DecisionFactoryInterface::class);
        $firstDecision = $decisionFactory->createValueDecision();
        $secondDecision = $decisionFactory->createValueDecision();

        $firstOutput = $firstDecision->make([
            'value' => 5,
        ]);
        $secondOutput = $secondDecision->make([
            'value' => 20,
        ]);

        self::assertSame(15, $firstOutput);
        self::assertSame(30, $secondOutput);
    }

    public function testItRegistersExpressionLanguage(): void
    {
        $expressionLanguage = self::getService('some_expression_language');

        self::assertInstanceOf(ExpressionLanguageInterface::class, $expressionLanguage);
        self::assertSame(3, $expressionLanguage->evaluate('1 + 2'));
    }
}
