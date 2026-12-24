<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\SecurityHeader\Listener;

use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class SecurityHeadersResponseListenerTest extends AbstractApplicationTestCase
{
    public function testHeadersAreNotSetOutsideLambda(): void
    {
        $response = self::handleHttpEvent('/pagination');

        self::assertArrayNotHasKey('X-Content-Type-Options', $response['multiValueHeaders']);
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testHeadersAreNotSetWhenSecurityHeadersAreDisabled(): void
    {
        self::bootKernel([
            'environment' => 'test_features_disabled',
        ]);

        $response = self::handleHttpEvent('/pagination');

        self::assertArrayNotHasKey('X-Content-Type-Options', $response['multiValueHeaders']);
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testHeadersAreSetInLambda(): void
    {
        $response = self::handleHttpEvent('/pagination');

        $headers = $response['multiValueHeaders'];
        self::assertSame(
            [
                'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(),'
                . ' payment=(), usb=()',
            ],
            $headers['Permissions-Policy']
        );
        self::assertSame(['strict-origin-when-cross-origin'], $headers['Referrer-Policy']);
        self::assertSame(['max-age=86400; includeSubDomains; preload'], $headers['Strict-Transport-Security']);
        self::assertSame(['nosniff'], $headers['X-Content-Type-Options']);
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testHeadersAreSetOnResponseReplacedByListener(): void
    {
        $response = self::handleHttpEvent('/pagination', [
            'multiValueQueryStringParameters' => [
                'replace' => ['1'],
            ],
        ]);

        self::assertSame('replaced', $response['body']);
        self::assertSame(['nosniff'], $response['multiValueHeaders']['X-Content-Type-Options']);
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testHeadersOfApplicationAreKept(): void
    {
        $response = self::handleHttpEvent('/cookies');

        self::assertSame(['no-referrer'], $response['multiValueHeaders']['Referrer-Policy']);
        self::assertSame(['nosniff'], $response['multiValueHeaders']['X-Content-Type-Options']);
    }
}
