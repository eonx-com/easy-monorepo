<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Rule;

use EonX\EasyDecision\Tests\Fixture\App\Rule\SomeNameRestrictedRule;
use EonX\EasyDecision\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class AbstractNameRestrictedRuleTest extends AbstractUnitTestCase
{
    #[TestWith([-10, -10], 'explicit')]
    #[TestWith([null, 0], 'default')]
    public function testGetPriority(?int $priority, int $expectedPriority): void
    {
        $rule = new SomeNameRestrictedRule($priority);

        self::assertSame($expectedPriority, $rule->getPriority());
    }
}
