<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\ErrorCodes\Provider;

use EonX\EasyErrorHandler\ErrorCodes\Provider\ErrorCodesFromInterfaceProvider;
use EonX\EasyErrorHandler\ErrorCodes\ValueObject\ErrorCode;
use EonX\EasyErrorHandler\Tests\Stub\ErrorCode\ErrorCodeInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\ErrorHandler\Error\ClassNotFoundError;

final class ErrorCodesFromInterfaceProviderTest extends TestCase
{
    public function testProvide(): void
    {
        $sut = new ErrorCodesFromInterfaceProvider(ErrorCodeInterface::class);

        $errorCodes = $sut->provide();

        self::assertSame(
            [
                ['ERROR_ORDER_CANCELLED', 21, ['ERROR', 'ORDER', 'CANCELLED'], '_'],
                ['ERROR_ORDER_EXPIRED', 23, ['ERROR', 'ORDER', 'EXPIRED'], '_'],
                ['ERROR_PRODUCT_INVALID', 12, ['ERROR', 'PRODUCT', 'INVALID'], '_'],
                ['ERROR_PRODUCT_MISSING', 10, ['ERROR', 'PRODUCT', 'MISSING'], '_'],
            ],
            \array_map(static fn(ErrorCode $errorCode): array => [
                $errorCode->getOriginalName(),
                $errorCode->getErrorCode(),
                $errorCode->getSplitName(),
                $errorCode->getGroupSeparator(),
            ], $errorCodes)
        );
    }

    public function testProvideThrowsErrorWhenInterfaceDoesNotExist(): void
    {
        // @phpstan-ignore argument.type (the interface must not exist)
        $sut = new ErrorCodesFromInterfaceProvider('SomeUnknownInterface');

        $this->expectException(ClassNotFoundError::class);
        $this->expectExceptionMessage('Class "SomeUnknownInterface" does not exist');

        $sut->provide();
    }
}
