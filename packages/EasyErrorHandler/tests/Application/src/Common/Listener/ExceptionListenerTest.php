<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Common\Listener;

use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Fixture\App\Controller\FailureController;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;

final class ExceptionListenerTest extends AbstractApplicationTestCase
{
    /**
     * @see testInvoke
     */
    public static function provideInvokeData(): iterable
    {
        yield 'Unexpected exception' => [
            'uri' => '/failures/unexpected',
            'expectedStatusCode' => 500,
            'expectedData' => [
                'custom_code' => 56,
                'custom_message' => 'Oops, something went wrong.',
                'custom_time' => '2026-01-02T03:04:05Z',
            ],
        ];

        yield 'Unknown route' => [
            'uri' => '/some-unknown-route',
            'expectedStatusCode' => 404,
            'expectedData' => [
                'custom_code' => 1,
                'custom_message' => 'Not Found',
                'custom_time' => '2026-01-02T03:04:05Z',
            ],
        ];

        yield 'Exception with configured status code' => [
            'uri' => '/failures/dummy',
            'expectedStatusCode' => 507,
            'expectedData' => [
                'custom_code' => 0,
                'custom_message' => 'Oops, something went wrong.',
                'custom_time' => '2026-01-02T03:04:05Z',
            ],
        ];

        yield 'Exception with configured string code' => [
            'uri' => '/failures/overflow',
            'expectedStatusCode' => 502,
            'expectedData' => [
                'custom_code' => 'some-string-code',
                'custom_message' => 'Oops, something went wrong.',
                'custom_time' => '2026-01-02T03:04:05Z',
            ],
        ];

        yield 'Exception with success status code' => [
            'uri' => '/failures/accepted',
            'expectedStatusCode' => 202,
            'expectedData' => [
                'custom_code' => 0,
                'custom_message' => 'Oops, something went wrong.',
                'custom_sub_code' => 0,
                'custom_time' => '2026-01-02T03:04:05Z',
            ],
        ];

        yield 'Exception with translated message' => [
            'uri' => '/failures/translatable',
            'expectedStatusCode' => 402,
            'expectedData' => [
                'custom_code' => 12,
                'custom_message' => 'Some user message with some-user-param',
                'custom_sub_code' => 34,
                'custom_time' => '2026-01-02T03:04:05Z',
            ],
        ];

        yield 'Exception with skipped translation' => [
            'uri' => '/failures/skip-translation',
            'expectedStatusCode' => 500,
            'expectedData' => [
                'custom_code' => 0,
                'custom_message' => 'some.user_message',
                'custom_sub_code' => 0,
                'custom_time' => '2026-01-02T03:04:05Z',
            ],
        ];

        yield 'Validation exception' => [
            'uri' => '/failures/validation',
            'expectedStatusCode' => 400,
            'expectedData' => [
                'custom_code' => 0,
                'custom_message' => 'Validation failed.',
                'custom_sub_code' => 0,
                'custom_time' => '2026-01-02T03:04:05Z',
                'custom_violations' => [
                    'another-field' => ['Another violation'],
                    'some-field' => ['Some violation'],
                ],
            ],
        ];

        $packageExceptions = [
            'bad-request' => [400, 'Bad Request'],
            'conflict' => [409, 'Conflict'],
            'error' => [500, 'Oops, something went wrong.'],
            'forbidden' => [403, 'Forbidden'],
            'not-found' => [404, 'Not Found'],
            'unauthorized' => [401, 'Unauthorized'],
        ];

        foreach ($packageExceptions as $name => [$statusCode, $message]) {
            yield 'Package exception ' . $name => [
                'uri' => '/failures/' . $name,
                'expectedStatusCode' => $statusCode,
                'expectedData' => [
                    'custom_code' => 0,
                    'custom_message' => $message,
                    'custom_sub_code' => 0,
                    'custom_time' => '2026-01-02T03:04:05Z',
                ],
            ];
        }
    }

    #[DataProvider('provideInvokeData')]
    public function testInvoke(string $uri, int $expectedStatusCode, array $expectedData): void
    {
        self::bootKernel();

        $response = self::request($uri);

        self::assertSame($expectedStatusCode, $response->getStatusCode());
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertSame($expectedData, self::getResponseData($response));
        self::assertCount(1, self::getLogger()->getErrorHandlerRecords());
    }

    public function testInvokeAddsHeadersOfCustomBuilders(): void
    {
        self::bootKernel(['environment' => 'custom_providers']);

        $response = self::request('/failures/unexpected');

        self::assertSame('Early', $response->headers->get('X-Some-Early'));
        self::assertSame('Late', $response->headers->get('X-Some-Late'));
    }

    public function testInvokeDoesNotRenderResponseWhenFormatIsNotSupported(): void
    {
        self::bootKernel();

        $response = self::request('/failures/unexpected', 'text/html');

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('text/html; charset=UTF-8', $response->headers->get('Content-Type'));
        self::assertStringNotContainsString('custom_message', (string) $response->getContent());
        self::assertCount(1, self::getLogger()->getErrorHandlerRecords());
    }

    public function testInvokePassesErrorHandlerToCustomBuilders(): void
    {
        self::bootKernel(['environment' => 'custom_providers']);

        $response = self::request('/failures/unexpected');

        self::assertSame(
            ['Early' => false, 'Late' => false],
            self::getResponseData($response)['custom_verbose']
        );
    }

    public function testInvokeRendersExtendedResponseWhenVerbose(): void
    {
        self::bootKernel(['environment' => 'verbose']);

        $response = self::request('/failures/translatable');

        $data = self::getResponseData($response);
        $trace = $data['custom_exception']['custom_trace'];
        unset($data['custom_exception']['custom_trace'], $data['custom_exception']['custom_line']);
        self::assertSame(402, $response->getStatusCode());
        self::assertSame([
            'custom_code' => 12,
            'custom_exception' => [
                'custom_class' => BaseExceptionStub::class,
                'custom_file' => new ReflectionClass(FailureController::class)->getFileName(),
                'custom_message' => 'Some exception message with some-param',
            ],
            'custom_message' => 'Some user message with some-user-param',
            'custom_sub_code' => 34,
            'custom_time' => '2026-01-02T03:04:05Z',
        ], $data);
        self::assertSame('__invoke', $trace[0]['function']);
    }

    public function testInvokeUsesCustomBuildersInPriorityOrder(): void
    {
        self::bootKernel(['environment' => 'custom_providers']);

        $response = self::request('/failures/unexpected');

        $data = self::getResponseData($response);
        self::assertSame(56, $data['custom_code']);
        self::assertSame('Late', $data['custom_message']);
        self::assertSame(['Early', 'Late'], $data['custom_order']);
    }

    public function testInvokeWithoutDefaultBuilders(): void
    {
        self::bootKernel(['environment' => 'without_default_builders']);

        $response = self::request('/failures/unexpected');

        self::assertSame(500, $response->getStatusCode());
        self::assertSame([], self::getResponseData($response));
        self::assertCount(1, self::getLogger()->getErrorHandlerRecords());
    }

    public function testInvokeWithoutDefaultReporters(): void
    {
        self::bootKernel(['environment' => 'without_default_reporters']);

        $response = self::request('/failures/unexpected');

        self::assertSame(500, $response->getStatusCode());
        self::assertSame([], self::getLogger()->getErrorHandlerRecords());
    }
}
