<?php
declare(strict_types=1);

namespace EonX\EasyRandom\Tests\Unit\Constraint;

use EonX\EasyRandom\Constraint\CallbackRandomStringConstraint;
use EonX\EasyRandom\Tests\Unit\AbstractUnitTestCase;

final class CallbackRandomStringConstraintTest extends AbstractUnitTestCase
{
    public function testIsValidSucceedsWithNonBooleanCallbackResult(): void
    {
        $sut = new CallbackRandomStringConstraint(
            static fn(string $randomString): int => \substr_count($randomString, '1')
        );

        self::assertTrue($sut->isValid('123'));
        self::assertFalse($sut->isValid('abc'));
    }
}
