<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\EasyHttpClient\Modifier;

use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Contracts\HttpClient\HttpClientInterface;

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

        yield 'explicit correlation id header is kept' => [
            'headers' => [
                'X-CORRELATION-ID' => 'explicit-correlation-id',
            ],
            'expectedHeaders' => [
                'X-CORRELATION-ID' => 'explicit-correlation-id',
                'X-REQUEST-ID' => 'request-id',
            ],
        ];

        yield 'explicit request id header is kept' => [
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

    public function testModifyRequestDataSucceedsAndKeepsOtherOptions(): void
    {
        self::arrangeHttpResponse('https://example.com/');

        $response = self::getContainer()->get(HttpClientInterface::class)
            ->request('GET', 'https://example.com/', [
                'user_data' => 'some-user-data',
            ]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('some-user-data', $response->getInfo('user_data'));
    }
}
