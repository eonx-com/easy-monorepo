<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Fixture\Factory;

use Bugsnag\Client;
use EonX\EasyBugsnag\Common\Factory\ClientFactoryInterface;
use EonX\EasyBugsnag\Laravel\EasyBugsnagServiceProvider;
use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use EonX\EasyUtils\Laravel\EasyUtilsServiceProvider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\Response;
use Illuminate\Queue\QueueServiceProvider;
use Symfony\Component\Filesystem\Filesystem;

final class LaravelApplicationFactory
{
    public const string BASE_PATH = __DIR__ . '/../app/var/laravel';

    private const array CONFIG = [
        'easy-bugsnag.api_key' => 'my-bugsnag-api-key',
        'logging.default' => 'null',
        'queue.default' => 'sync',
    ];

    private const array PROVIDERS = [
        EasyBugsnagServiceProvider::class,
        EasyUtilsServiceProvider::class,
    ];

    /**
     * @param class-string<\Illuminate\Support\ServiceProvider>[]|null $excludedProviders
     */
    public static function create(?array $config = null, ?array $excludedProviders = null): Application
    {
        new Filesystem()
            ->mkdir([self::BASE_PATH . '/bootstrap/cache', self::BASE_PATH . '/storage']);

        $app = Application::configure((string) \realpath(self::BASE_PATH))
            ->withProviders(\array_diff(self::PROVIDERS, $excludedProviders ?? []), false)
            ->withExceptions()
            ->create();
        $app->afterBootstrapping(
            LoadConfiguration::class,
            static fn(Application $app) => $app->make('config')
                ->set([...self::CONFIG, ...$config ?? []])
        );
        $app->afterBootstrapping(HandleExceptions::class, static fn(): bool => \restore_error_handler());
        $app->beforeBootstrapping(
            RegisterProviders::class,
            static fn(Application $app) => $app->register(QueueServiceProvider::class)
        );

        $app->singleton(RequestRecorder::class);
        $app->extend(
            ClientFactoryInterface::class,
            static fn(ClientFactoryInterface $clientFactory): ClientFactoryInterface => $clientFactory->setHttpClient(
                $app->make(RequestRecorder::class)
                    ->createHttpClient()
            )
        );

        $app->make(Kernel::class)
            ->bootstrap();
        self::registerRoutes($app);

        return $app;
    }

    private static function registerRoutes(Application $app): void
    {
        $app->make('router')
            ->get('/notify', static function (Client $client): Response {
                $client->notifyError('Some error', 'Some message');

                return new Response();
            });
    }
}
