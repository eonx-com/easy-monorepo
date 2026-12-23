<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Common\Factory;

use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class SymfonySerializerErrorResponseFactoryTest extends AbstractApplicationTestCase
{
    /**
     * @see testCreate
     */
    public static function provideCreateData(): iterable
    {
        yield 'Requested format' => [
            'uri' => '/failures/unexpected.xml',
            'expectedStatusCode' => 500,
            'expectedContentType' => 'text/xml; charset=utf-8',
            'expectedContent' => "<?xml version=\"1.0\"?>\n<response><custom_code>56</custom_code>"
                . '<custom_message>Oops, something went wrong.</custom_message>'
                . "<custom_time>2026-01-02T03:04:05Z</custom_time></response>\n",
        ];

        yield 'Requested format with status code of exception' => [
            'uri' => '/failures/translatable.xml',
            'expectedStatusCode' => 402,
            'expectedContentType' => 'text/xml; charset=utf-8',
            'expectedContent' => "<?xml version=\"1.0\"?>\n<response><custom_code>12</custom_code>"
                . '<custom_message>Some user message with some-user-param</custom_message>'
                . '<custom_sub_code>34</custom_sub_code>'
                . "<custom_time>2026-01-02T03:04:05Z</custom_time></response>\n",
        ];

        yield 'First configured format when no format is requested' => [
            'uri' => '/failures/unexpected',
            'expectedStatusCode' => 500,
            'expectedContentType' => 'application/problem+json; charset=utf-8',
            'expectedContent' => '{"custom_code":56,"custom_message":"Oops, something went wrong.",'
                . '"custom_time":"2026-01-02T03:04:05Z"}',
        ];
    }

    #[DataProvider('provideCreateData')]
    public function testCreate(
        string $uri,
        int $expectedStatusCode,
        string $expectedContentType,
        string $expectedContent,
    ): void {
        self::bootKernel(['environment' => 'serializer_response']);

        $response = self::request($uri, 'text/html');

        self::assertSame($expectedStatusCode, $response->getStatusCode());
        self::assertSame($expectedContent, $response->getContent());
        self::assertSame($expectedContentType, $response->headers->get('Content-Type'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertSame('deny', $response->headers->get('X-Frame-Options'));
    }
}
