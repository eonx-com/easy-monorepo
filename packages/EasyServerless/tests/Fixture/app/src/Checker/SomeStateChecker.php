<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Checker;

use EonX\EasyServerless\State\Checker\StateCheckerInterface;
use RuntimeException;

final class SomeStateChecker implements StateCheckerInterface
{
    private bool $isValid = true;

    public function check(): void
    {
        if ($this->isValid === false) {
            throw new RuntimeException('Some state is not valid.');
        }
    }

    public function invalidate(): void
    {
        $this->isValid = false;
    }
}
