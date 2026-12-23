<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Stub\Driver;

use EonX\EasyErrorHandler\Common\Driver\AbstractVerboseStrategyDriver;
use Symfony\Component\HttpFoundation\Request;
use Throwable;

final class VerboseStrategyDriverStub extends AbstractVerboseStrategyDriver
{
    public function __construct(
        private readonly ?bool $isVerbose,
        ?int $priority = null,
    ) {
        parent::__construct($priority);
    }

    public function isVerbose(Throwable $throwable, ?Request $request = null): ?bool
    {
        return $this->isVerbose;
    }
}
