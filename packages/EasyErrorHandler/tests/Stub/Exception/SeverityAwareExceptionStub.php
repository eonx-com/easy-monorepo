<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Stub\Exception;

use EonX\EasyErrorHandler\Common\Enum\ExceptionSeverity;
use EonX\EasyErrorHandler\Common\Exception\SeverityAwareExceptionInterface;
use Exception;

final class SeverityAwareExceptionStub extends Exception implements SeverityAwareExceptionInterface
{
    public function getSeverity(): ExceptionSeverity
    {
        return ExceptionSeverity::Info;
    }
}
