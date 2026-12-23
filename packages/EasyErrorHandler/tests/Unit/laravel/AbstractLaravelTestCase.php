<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Laravel;

use Bugsnag\Client;
use Bugsnag\Configuration;
use EonX\EasyErrorHandler\Laravel\EasyErrorHandlerServiceProvider;
use EonX\EasyErrorHandler\Tests\Fixture\App\Recorder\ReportRecorder;
use EonX\EasyErrorHandler\Tests\Stub\Logger\LoggerStub;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Translation\TranslationServiceProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

abstract class AbstractLaravelTestCase extends TestCase
{
    private ?Application $app = null;

    protected function getApplication(?array $config = null, bool $useCustomResponseKeys = true): Application
    {
        if ($this->app !== null) {
            return $this->app;
        }

        $this->app = new Application(__DIR__);
        $this->app->instance('config', new ConfigRepository(['app' => ['locale' => 'en', 'fallback_locale' => 'en']]));
        $this->app->register(FilesystemServiceProvider::class);
        $this->app->register(TranslationServiceProvider::class);

        $config ??= [];

        if ($useCustomResponseKeys) {
            $config['easy-error-handler']['response'] = [
                'code' => 'custom_code',
                'exception' => 'custom_exception',
                'extended_exception_keys' => [
                    'class' => 'custom_class',
                    'file' => 'custom_file',
                    'line' => 'custom_line',
                    'message' => 'custom_message',
                    'trace' => 'custom_trace',
                ],
                'message' => 'custom_message',
                'sub_code' => 'custom_sub_code',
                'time' => 'custom_time',
                'violations' => 'custom_violations',
            ];
        }

        \config($config);

        $this->app->register(EasyErrorHandlerServiceProvider::class);
        $this->app->singleton(ReportRecorder::class);
        $this->app->singleton(Client::class, static fn(Container $app): Client => new Client(
            new Configuration('some-key'),
            null,
            $app->make(ReportRecorder::class)
                ->createHttpClient()
        ));
        $this->app->instance(LoggerInterface::class, new LoggerStub());
        $this->app->boot();

        return $this->app;
    }

    /**
     * @return list<array>
     */
    protected function getBugsnagReports(): array
    {
        $app = $this->getApplication();
        $app->make(Client::class)
            ->flush();

        return $app->make(ReportRecorder::class)
            ->getReports();
    }

    protected function getLogger(): LoggerStub
    {
        /** @var \EonX\EasyErrorHandler\Tests\Stub\Logger\LoggerStub $logger */
        $logger = $this->getApplication()
            ->make(LoggerInterface::class);

        return $logger;
    }
}
