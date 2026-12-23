<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application\SymfonySecurity\Controller;

use EonX\EasySecurity\Tests\Application\AbstractApplicationTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use UnexpectedValueException;

final class EasySecurityLoginControllerTest extends AbstractApplicationTestCase
{
    public function testLoggedInUserIsRedirectedFromLoginFormToDefaultTargetPath(): void
    {
        $client = self::createClient();
        self::logIn($client, 'some-password');

        $client->request('GET', '/easy-security/login');

        self::assertResponseRedirects('/account/user');
    }

    public function testLoginFormContainsCsrfTokenAndSetsSecureCookie(): void
    {
        $client = self::createClient();

        $crawler = $client->request('GET', 'https://localhost/easy-security/login');

        self::assertResponseIsSuccessful();
        $csrfToken = $crawler->filterXPath('//input[@name="_csrf_token"]')
            ->attr('value');
        $cookie = $client->getResponse()
            ->headers
            ->getCookies()[0];
        self::assertNotEmpty($csrfToken);
        self::assertStringContainsString($csrfToken, (string) $cookie);
        self::assertTrue($cookie->isSecure());
        self::assertSame('strict', $cookie->getSameSite());
    }

    public function testLoginFormShowsErrorAndUsernameAfterFailedLogin(): void
    {
        $client = self::createClient();
        self::logIn($client, 'some-wrong-password');

        $crawler = $client->followRedirect();

        self::assertSame(
            'Login failed: Invalid credentials.',
            $crawler->filterXPath('//div[@class="error"]')
                ->text()
        );
        self::assertSame(
            'some-username',
            $crawler->filterXPath('//input[@name="_username"]')
                ->attr('value')
        );
    }

    /**
     * @see packages/EasySecurity/tests/Fixture/app/config/packages/test_default_target_path_null/security.php
     */
    public function testLoginFormThrowsExceptionForLoggedInUserWithoutDefaultTargetPath(): void
    {
        $client = self::createClient([
            'environment' => 'test_default_target_path_null',
        ]);
        $client->request('GET', '/account/user');
        self::logIn($client, 'some-password');
        self::assertResponseRedirects('http://localhost/account/user');
        $client->catchExceptions(false);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Default target path not set in authentication success handler options.');

        $client->request('GET', '/easy-security/login');
    }

    public function testUserLogsInWithLoginForm(): void
    {
        $client = self::createClient();
        self::logIn($client, 'some-password');
        self::assertResponseRedirects('http://localhost/account/user');

        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSame([
            'context_user' => null,
            'symfony_user' => 'some-username',
        ], self::decodeResponse($client->getResponse()));
    }

    private static function logIn(KernelBrowser $client, string $password): void
    {
        $client->request('GET', '/easy-security/login');

        $client->submitForm('Login', [
            '_password' => $password,
            '_username' => 'some-username',
        ]);
    }
}
