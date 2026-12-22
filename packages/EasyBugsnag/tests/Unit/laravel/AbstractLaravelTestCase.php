<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Laravel;

use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use EonX\EasyBugsnag\Tests\Fixture\Factory\LaravelApplicationFactory;
use Illuminate\Container\Container;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

abstract class AbstractLaravelTestCase extends TestCase
{
    private ?Application $app = null;

    private string $timezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone = \date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        $this->app = null;

        HandleExceptions::flushState($this);
        RegisterProviders::flushState();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance();
        \date_default_timezone_set($this->timezone);
        new Filesystem()
            ->remove(LaravelApplicationFactory::BASE_PATH);

        parent::tearDown();
    }

    /**
     * @param class-string<\Illuminate\Support\ServiceProvider>[]|null $excludedProviders
     */
    protected function getApp(?array $config = null, ?array $excludedProviders = null): Application
    {
        return $this->app ??= LaravelApplicationFactory::create($config, $excludedProviders);
    }

    protected function getRequestRecorder(): RequestRecorder
    {
        return $this->getApp()
            ->make(RequestRecorder::class);
    }

    protected function handleRequest(string $uri): void
    {
        $this->getApp()
            ->make(Kernel::class)
            ->handle(Request::create($uri));
    }
}
