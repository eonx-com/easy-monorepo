<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Stub\State\Checker;

use EonX\EasyServerless\State\Checker\StateCheckerInterface;

final class StateCheckerStub implements StateCheckerInterface
{
    public function check(): void {}
}
