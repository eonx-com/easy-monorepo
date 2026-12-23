<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Fixture\App\Enum;

use EonX\EasyErrorHandler\ErrorCodes\Attribute\AsErrorCodes;

#[AsErrorCodes]
enum PaymentErrorCode: int
{
    case PaymentCardDeclined = 205;

    case PaymentCardExpired = 201;

    case RefundAmountTooHigh = 100;

    case RefundAmountTooLow = 102;
}
