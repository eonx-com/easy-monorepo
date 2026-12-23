<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application;

use EonX\EasySwoole\Common\Enum\RequestAttribute;
use EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;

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

        Request::setTrustedProxies([], 0);
        $_ENV = $this->env;
        $_SERVER = $this->server;
    }

    protected static function createEasySwooleRequest(string $path, array $server = []): Request
    {
        $request = Request::create($path, server: $server);
        $request->attributes->set(RequestAttribute::EasySwooleEnabled->value, true);

        return $request;
    }

    protected static function getKernelClass(): string
    {
        return ApplicationKernel::class;
    }
}
