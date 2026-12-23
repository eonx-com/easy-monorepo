<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Fixture\App\Enum;

use EonX\EasyErrorHandler\ErrorCodes\Attribute\AsErrorCodes;

#[AsErrorCodes]
enum UserErrorCode: int
{
    case UserLocked = 301;

    case UserNotFound = 300;
}
