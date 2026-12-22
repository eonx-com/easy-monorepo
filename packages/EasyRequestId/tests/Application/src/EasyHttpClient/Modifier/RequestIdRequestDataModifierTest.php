<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\EasyHttpClient\Modifier;

use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class RequestIdRequestDataModifierTest extends AbstractApplicationTestCase
{
    /**
     * @see testModifyRequestDataSucceeds
     */
    public static function provideHeaders(): iterable
    {
        yield 'no headers' => [
            'headers' => [],
            'expectedHeaders' => [
                'X-CORRELATION-ID' => 'correlation-id',
                'X-REQUEST-ID' => 'request-id',
            ],
        ];

        yield 'explicit id header is kept' => [
            'headers' => [
                'X-Custom' => 'custom',
                'X-REQUEST-ID' => 'explicit-request-id',
            ],
            'expectedHeaders' => [
                'X-Custom' => 'custom',
                'X-REQUEST-ID' => 'explicit-request-id',
                'X-CORRELATION-ID' => 'correlation-id',
            ],
        ];
    }

    #[DataProvider('provideHeaders')]
    public function testModifyRequestDataSucceeds(array $headers, array $expectedHeaders): void
    {
        self::bootKernel();
        self::handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        $sentHeaders = self::sendHttpRequest($headers);

        self::assertSame($expectedHeaders, $sentHeaders);
    }
}
