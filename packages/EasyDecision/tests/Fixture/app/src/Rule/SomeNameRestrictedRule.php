<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Fixture\App\Rule;

use EonX\EasyDecision\Rule\AbstractNameRestrictedRule;

final class SomeNameRestrictedRule extends AbstractNameRestrictedRule
{
    public function proceed(array $input): int
    {
        return $input['value'] * 2;
    }

    public function supports(array $input): bool
    {
        return true;
    }

    public function toString(): string
    {
        return 'some-name-restricted-rule';
    }

    protected function getDecisionName(): string
    {
        return 'some-restricted-decision';
    }
}
