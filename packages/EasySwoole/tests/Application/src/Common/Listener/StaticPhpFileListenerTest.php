<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Common\Listener;

use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;

final class StaticPhpFileListenerTest extends AbstractApplicationTestCase
{
    /**
     * @see testItIgnoresPath
     */
    public static function provideIgnoredPaths(): iterable
    {
        yield 'allowed file does not exist' => [
            'path' => '/missing_page.php',
            'expectedStatusCode' => 404,
        ];

        yield 'file is not allowed' => [
            'path' => '/not_allowed_page.php',
            'expectedStatusCode' => 404,
        ];

        yield 'not a PHP file' => [
            'path' => '/some-text',
            'expectedStatusCode' => 200,
        ];
    }

    #[DataProvider('provideIgnoredPaths')]
    public function testItIgnoresPath(string $path, int $expectedStatusCode): void
    {
        $this->expectOutputString('');
        $kernel = self::bootKernel(['environment' => 'static_php_files']);

        $response = $kernel->handle(self::createEasySwooleRequest($path));

        self::assertSame($expectedStatusCode, $response->getStatusCode());
    }

    public function testItIgnoresRequestWithoutEasySwoole(): void
    {
        $kernel = self::bootKernel(['environment' => 'static_php_files']);

        $response = $kernel->handle(Request::create('/response_page.php'));

        self::assertSame(404, $response->getStatusCode());
    }

    public function testItOutputsFile(): void
    {
        $this->expectOutputString('Some output');
        $kernel = self::bootKernel(['environment' => 'static_php_files']);

        $response = $kernel->handle(self::createEasySwooleRequest('/output_page.php'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('', $response->getContent());
    }

    public function testItUsesResponseFromFile(): void
    {
        $kernel = self::bootKernel(['environment' => 'static_php_files']);

        $response = $kernel->handle(self::createEasySwooleRequest('/response_page.php'));

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('Some response', $response->getContent());
    }
}
