<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Configurator;

use EonX\EasyDecision\Configurator\SetExpressionLanguageDecisionConfigurator;
use EonX\EasyDecision\Decision\ValueDecision;
use EonX\EasyDecision\Factory\ExpressionLanguageFactory;
use EonX\EasyDecision\Tests\Unit\AbstractUnitTestCase;

final class SetExpressionLanguageDecisionConfiguratorTest extends AbstractUnitTestCase
{
    public function testConfigureKeepsExistingExpressionLanguage(): void
    {
        $expressionLanguage = $this->createExpressionLanguage();
        $decision = new ValueDecision()
            ->setExpressionLanguage($expressionLanguage);
        $configurator = new SetExpressionLanguageDecisionConfigurator(new ExpressionLanguageFactory());

        $configurator->configure($decision);

        self::assertSame($expressionLanguage, $decision->getExpressionLanguage());
    }

    public function testConfigureSetsSeparateExpressionLanguageOnEachDecision(): void
    {
        $firstDecision = new ValueDecision();
        $secondDecision = new ValueDecision();
        $configurator = new SetExpressionLanguageDecisionConfigurator(new ExpressionLanguageFactory());

        $configurator->configure($firstDecision);
        $configurator->configure($secondDecision);

        self::assertNotNull($firstDecision->getExpressionLanguage());
        self::assertNotNull($secondDecision->getExpressionLanguage());
        self::assertNotSame($firstDecision->getExpressionLanguage(), $secondDecision->getExpressionLanguage());
    }
}
