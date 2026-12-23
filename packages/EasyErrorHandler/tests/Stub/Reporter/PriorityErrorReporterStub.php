<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Stub\Reporter;

use EonX\EasyErrorHandler\Common\Reporter\AbstractErrorReporter;
use EonX\EasyErrorHandler\Common\Resolver\ErrorLogLevelResolverInterface;
use Psr\Log\LoggerInterface;
use Throwable;

final class PriorityErrorReporterStub extends AbstractErrorReporter
{
    public function __construct(
        ErrorLogLevelResolverInterface $errorLogLevelResolver,
        private readonly LoggerInterface $logger,
        private readonly string $name,
        ?int $priority = null,
    ) {
        parent::__construct($errorLogLevelResolver, $priority);
    }

    public function report(Throwable $throwable): void
    {
        $this->logger->info($this->name);
    }
}
