<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application\SymfonySecurity\Authenticator;

use EonX\EasySecurity\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySecurity\Tests\Fixture\App\Configurator\ApiKeySecurityContextConfigurator;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use Symfony\Component\HttpFoundation\Response;

final class SecurityContextAuthenticatorTest extends AbstractApplicationTestCase
{
    public function testItAuthenticatesAsFakeUserWhenUserOfSecurityContextIsNotSymfonyUser(): void
    {
        $response = self::requestWithApiKey(
            self::createClient(),
            '/api/user',
            ApiKeySecurityContextConfigurator::API_KEY_NOT_SYMFONY_USER
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame([
            'context_user' => 'some-not-symfony-user',
            'symfony_user' => 'easy_security.fake_user',
        ], self::decodeResponse($response));
    }

    public function testItAuthenticatesUserOfSecurityContext(): void
    {
        $response = self::requestWithApiKey(
            self::createClient(),
            '/api/user',
            ApiKeySecurityContextConfigurator::API_KEY_FULL
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame([
            'context_user' => 'some-symfony-user',
            'symfony_user' => 'some-symfony-user',
        ], self::decodeResponse($response));
    }

    public function testItForgetsUserOfPreviousRequest(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $firstResponse = self::requestWithApiKey(
            $client,
            '/api/user',
            ApiKeySecurityContextConfigurator::API_KEY_FULL
        );

        $client->request('GET', '/api/user');

        self::assertSame(200, $firstResponse->getStatusCode());
        self::assertUnauthorized($client->getResponse(), 'Basic realm="some-realm"');
    }

    public function testItLogsAuthenticationFailure(): void
    {
        self::requestWithApiKey(
            self::createClient(),
            '/api/user',
            ApiKeySecurityContextConfigurator::API_KEY_WITHOUT_USER
        );

        $records = self::getAuthenticationFailureRecords();
        self::assertCount(1, $records);
        self::assertSame('security', $records[0]->channel);
        self::assertSame([
            'data' => [],
            'message' => 'An authentication exception occurred.',
        ], $records[0]->context);
    }

    public function testItLogsAuthenticationFailureAsEntryPoint(): void
    {
        $client = self::createClient();

        $client->request('GET', '/entry-point/user');

        $records = self::getAuthenticationFailureRecords();
        self::assertCount(1, $records);
        self::assertSame([
            'data' => [],
            'message' => 'Not privileged to request the resource.',
        ], $records[0]->context);
    }

    public function testItReturnsUnauthorizedAsEntryPoint(): void
    {
        $client = self::createClient();

        $client->request('GET', '/entry-point/user');

        self::assertUnauthorized($client->getResponse(), 'Basic realm="some-realm"');
    }

    public function testItReturnsUnauthorizedWithoutUserInSecurityContext(): void
    {
        $response = self::requestWithApiKey(
            self::createClient(),
            '/api/user',
            ApiKeySecurityContextConfigurator::API_KEY_WITHOUT_USER
        );

        self::assertUnauthorized($response, 'Basic realm="api-key"');
    }

    private static function assertUnauthorized(Response $response, string $expectedChallenge): void
    {
        self::assertSame(401, $response->getStatusCode());
        self::assertSame($expectedChallenge, $response->headers->get('WWW-Authenticate'));
        self::assertSame([
            'code' => 401,
            'message' => 'Unauthorized',
            'subCode' => 0,
        ], self::decodeResponse($response));
    }

    /**
     * @return \Monolog\LogRecord[]
     */
    private static function getAuthenticationFailureRecords(): array
    {
        return \array_values(\array_filter(
            self::getService(TestHandler::class)->getRecords(),
            static fn(LogRecord $record): bool => $record->message === 'Authentication exception'
        ));
    }
}
