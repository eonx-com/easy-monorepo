<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Stub\Resolver;

use EonX\EasyLogging\Enum\BugsnagSeverity;
use EonX\EasyLogging\Resolver\BugsnagSeverityResolverInterface;
use Monolog\Level;

final class InfoBugsnagSeverityResolverStub implements BugsnagSeverityResolverInterface
{
    public function resolve(Level $level): BugsnagSeverity
    {
        return BugsnagSeverity::Info;
    }
}
