<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application;

use Carbon\Carbon;
use EonX\EasyErrorHandler\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyErrorHandler\Tests\Stub\Logger\LoggerStub;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

abstract class AbstractApplicationTestCase extends KernelTestCase
{
    use ContainerServiceTrait;

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $var = __DIR__ . '/../Fixture/app/var';

        if ($filesystem->exists($var)) {
            $filesystem->remove($var);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-01-02T03:04:05Z');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    protected static function executeCommand(string $name, ?array $parameters = null): string
    {
        /** @var \EonX\EasyErrorHandler\Tests\Fixture\App\Kernel\ApplicationKernel $kernel */
        $kernel = self::$kernel;
        $application = new Application($kernel);
        $application->setAutoExit(false);
        $output = new BufferedOutput();

        $application->run(new ArrayInput(['command' => $name, ...$parameters ?? []]), $output);

        return $output->fetch();
    }

    protected static function getKernelClass(): string
    {
        return ApplicationKernel::class;
    }

    protected static function getLogger(): LoggerStub
    {
        /** @var \EonX\EasyErrorHandler\Tests\Stub\Logger\LoggerStub $logger */
        $logger = self::getService('logger');

        return $logger;
    }

    protected static function getResponseData(Response $response): array
    {
        return (array) \json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, string>|null $server
     */
    protected static function request(string $uri, ?string $accept = null, ?array $server = null): Response
    {
        /** @var \EonX\EasyErrorHandler\Tests\Fixture\App\Kernel\ApplicationKernel $kernel */
        $kernel = self::$kernel;
        $request = Request::create($uri, server: [
            'HTTP_ACCEPT' => $accept ?? 'application/json',
            ...$server ?? [],
        ]);
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        return $response;
    }
}
