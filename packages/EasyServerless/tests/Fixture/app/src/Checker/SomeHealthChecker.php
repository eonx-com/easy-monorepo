<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Checker;

use EonX\EasyServerless\Health\Checker\HealthCheckerInterface;
use EonX\EasyServerless\Health\ValueObject\HealthCheckResult;

final class SomeHealthChecker implements HealthCheckerInterface
{
    private ?string $reason = null;

    public function check(): HealthCheckResult
    {
        return new HealthCheckResult($this->reason === null, $this->reason);
    }

    public function getName(): string
    {
        return 'some-checker';
    }

    public function invalidate(string $reason): void
    {
        $this->reason = $reason;
    }
}
