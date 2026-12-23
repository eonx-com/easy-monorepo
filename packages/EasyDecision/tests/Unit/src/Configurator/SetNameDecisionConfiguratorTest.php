<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Configurator;

use EonX\EasyDecision\Configurator\SetNameDecisionConfigurator;
use EonX\EasyDecision\Factory\DecisionFactory;
use EonX\EasyDecision\Provider\ConfigMappingProvider;
use EonX\EasyDecision\Tests\Unit\AbstractUnitTestCase;

final class SetNameDecisionConfiguratorTest extends AbstractUnitTestCase
{
    public function testConfigureUsesNameOfConfiguratorWithHighestPriority(): void
    {
        $decisionFactory = new DecisionFactory(new ConfigMappingProvider([]), [
            new SetNameDecisionConfigurator('some-high-priority-name', 10),
            new SetNameDecisionConfigurator('some-default-priority-name'),
        ]);

        $decision = $decisionFactory->createValueDecision();

        self::assertSame('some-high-priority-name', $decision->getName());
    }
}
