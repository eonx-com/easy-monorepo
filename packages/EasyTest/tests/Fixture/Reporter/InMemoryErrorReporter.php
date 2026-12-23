<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\Reporter;

use EonX\EasyErrorHandler\Common\Reporter\ErrorReporterInterface;
use Throwable;

final class InMemoryErrorReporter implements ErrorReporterInterface
{
    /**
     * @var \Throwable[]
     */
    private array $reportedErrors = [];

    public function getPriority(): int
    {
        return 0;
    }

    /**
     * @return \Throwable[]
     */
    public function getReportedErrors(): array
    {
        return $this->reportedErrors;
    }

    public function report(Throwable $throwable): void
    {
        $this->reportedErrors[] = $throwable;
    }
}
