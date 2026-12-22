<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Configurator;

use EonX\EasyDecision\Configurator\SetDefaultOutputDecisionConfigurator;
use EonX\EasyDecision\Factory\DecisionFactory;
use EonX\EasyDecision\Provider\ConfigMappingProvider;
use EonX\EasyDecision\Tests\Unit\AbstractUnitTestCase;

final class SetDefaultOutputDecisionConfiguratorTest extends AbstractUnitTestCase
{
    public function testConfigureSetsOutputOfDecisionWithoutRules(): void
    {
        $decisionFactory = new DecisionFactory(new ConfigMappingProvider([]), [
            new SetDefaultOutputDecisionConfigurator(false),
        ]);

        $output = $decisionFactory->createUnanimousDecision()
            ->make([]);

        self::assertFalse($output);
    }

    public function testConfigureUsesOutputOfConfiguratorWithHighestPriority(): void
    {
        $decisionFactory = new DecisionFactory(new ConfigMappingProvider([]), [
            new SetDefaultOutputDecisionConfigurator('some-high-priority-output', 10),
            new SetDefaultOutputDecisionConfigurator('some-default-priority-output'),
        ]);

        $output = $decisionFactory->createUnanimousDecision()
            ->make([]);

        self::assertSame('some-high-priority-output', $output);
    }
}
