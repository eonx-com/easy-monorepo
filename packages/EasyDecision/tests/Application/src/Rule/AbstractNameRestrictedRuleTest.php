<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Application\Rule;

use EonX\EasyDecision\Factory\DecisionFactoryInterface;
use EonX\EasyDecision\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class AbstractNameRestrictedRuleTest extends AbstractApplicationTestCase
{
    /**
     * @param string[] $expectedRules
     */
    #[TestWith(['some-other-decision', ['add(10)']], 'not supported name')]
    #[TestWith(['some-restricted-decision', ['add(10)', 'some-name-restricted-rule']], 'supported name')]
    public function testSupportsDecision(string $decisionName, array $expectedRules): void
    {
        $decision = self::getService(DecisionFactoryInterface::class)->createValueDecision($decisionName);

        $decision->make([
            'value' => 5,
        ]);

        self::assertEqualsCanonicalizing(
            $expectedRules,
            \array_keys($decision->getContext()->getRuleOutputs())
        );
    }
}
