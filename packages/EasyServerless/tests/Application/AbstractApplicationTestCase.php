<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application;

use Bref\Bref;
use Bref\Context\Context;
use EonX\EasyServerless\Aws\HttpHandler\SymfonyHttpHandler;
use EonX\EasyServerless\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;

abstract class AbstractApplicationTestCase extends KernelTestCase
{
    use ContainerServiceTrait;

    private array $env = [];

    private array $server = [];

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        new Filesystem()
            ->remove(__DIR__ . '/../Fixture/app/var');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->env = $_ENV;
        $this->server = $_SERVER;
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        Bref::reset();
        Request::setTrustedProxies([], 0);
        $_ENV = $this->env;
        $_SERVER = $this->server;
        \putenv('APP_RUNTIME_MODE');
        \putenv('LAMBDA_REQUEST_CONTEXT');
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        Bref::reset();

        return parent::createKernel($options);
    }

    protected static function getKernelClass(): string
    {
        return ApplicationKernel::class;
    }

    /**
     * @return array{statusCode: int, multiValueHeaders: array<string, string[]>, body: string}
     */
    protected static function handleHttpEvent(string $path, array $event = []): array
    {
        /** @var array{statusCode: int, multiValueHeaders: array<string, string[]>, body: string} $response */
        $response = self::getService(SymfonyHttpHandler::class)->handle([
            'httpMethod' => 'GET',
            'multiValueHeaders' => [],
            'path' => $path,
            'requestContext' => [],
            ...$event,
        ], Context::fake());

        return $response;
    }
}
