<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\Common\Resolver;

use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\Common\Resolver\FromArrayResolver;
use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class FromArrayResolverTest extends AbstractApplicationTestCase
{
    /**
     * @see testInvokeSucceeds
     */
    public static function provideArrayData(): iterable
    {
        yield 'both ids' => [
            'array' => [
                'X-CORRELATION-ID' => 'correlation-id',
                'X-REQUEST-ID' => 'request-id',
            ],
            'expectedCorrelationId' => 'correlation-id',
            'expectedRequestId' => 'request-id',
        ];

        yield 'only request id' => [
            'array' => [
                'X-REQUEST-ID' => 'request-id',
            ],
            'expectedCorrelationId' => null,
            'expectedRequestId' => 'request-id',
        ];

        yield 'empty string and non-string value' => [
            'array' => [
                'X-CORRELATION-ID' => '',
                'X-REQUEST-ID' => 123,
            ],
            'expectedCorrelationId' => null,
            'expectedRequestId' => null,
        ];
    }

    #[DataProvider('provideArrayData')]
    public function testInvokeSucceeds(
        array $array,
        ?string $expectedCorrelationId,
        ?string $expectedRequestId,
    ): void {
        $requestIdProvider = self::getContainer()->get(RequestIdProviderInterface::class);
        $sut = new FromArrayResolver($array, $requestIdProvider);

        $result = $sut();

        self::assertSame($expectedCorrelationId, $result->getCorrelationId());
        self::assertSame($expectedRequestId, $result->getRequestId());
    }
}
