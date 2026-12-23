<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Stub\ErrorCode;

interface ErrorCodeInterface
{
    public const int ANOTHER_CONSTANT = 99;

    public const int ERROR_ORDER_CANCELLED = 21;

    public const int ERROR_ORDER_EXPIRED = 23;

    public const int ERROR_PRODUCT_INVALID = 12;

    public const int ERROR_PRODUCT_MISSING = 10;
}
