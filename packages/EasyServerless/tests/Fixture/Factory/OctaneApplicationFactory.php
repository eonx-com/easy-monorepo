<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\Factory;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Octane\OctaneServiceProvider;

final class OctaneApplicationFactory
{
    public static function create(string $basePath): Application
    {
        $app = Application::configure($basePath)
            ->withProviders([OctaneServiceProvider::class])
            ->withRouting(using: static function (): void {
                Route::get(
                    '/cookies',
                    static fn(Request $request): JsonResponse => new JsonResponse($request->cookies->all())
                );
            })
            ->withMiddleware()
            ->withExceptions()
            ->create();

        $app->afterBootstrapping(LoadConfiguration::class, static function (Application $app): void {
            $app->make('config')
                ->set('app.key', 'some-key-with-exactly-32-symbols');
        });

        return $app;
    }
}
