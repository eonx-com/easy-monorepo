<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Laravel;

use Bugsnag\Client;
use Carbon\Carbon;
use EonX\EasyBugsnag\Laravel\Middleware\SessionTrackingMiddleware;
use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use EonX\EasyBugsnag\Tests\Fixture\Factory\LaravelApplicationFactory;
use EonX\EasyBugsnag\Tests\Fixture\Job\SomeJob;
use EonX\EasyBugsnag\Tests\Fixture\Runner\ScriptRunner;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;

final class SessionTrackingTest extends AbstractLaravelTestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @see testStoredSessionsExpire
     */
    public static function provideExpiryData(): iterable
    {
        yield 'not expired' => [59, [1, 1]];

        yield 'expired' => [61, [1]];
    }

    public function testCustomCacheStore(): void
    {
        $cacheDir = LaravelApplicationFactory::BASE_PATH . '/some-cache';
        $this->getApp([
            'cache.stores.some-store' => [
                'driver' => 'file',
                'path' => $cacheDir,
            ],
            'easy-bugsnag.session_tracking' => [
                'cache_store' => 'some-store',
                'enabled' => true,
            ],
        ]);

        $this->handleRequest('/notify');

        self::assertDirectoryExists($cacheDir);
    }

    public function testCustomDelimiterOfExcludedUrls(): void
    {
        $this->getApp([
            'easy-bugsnag.session_tracking' => [
                'enabled' => true,
                'exclude_urls' => ['#'],
                'exclude_urls_delimiter' => '~',
            ],
        ]);

        $this->handleRequest('/notify');

        self::assertSame([1], $this->getRequestRecorder()->getSentSessionCounts());
    }

    public function testJobStartsNoSessionByDefault(): void
    {
        $app = $this->getApp([
            'easy-bugsnag.session_tracking.enabled' => true,
        ]);

        $app->make('queue')
            ->push(new SomeJob());

        self::assertSame([], $this->getRequestRecorder()->getSentSessionCounts());
    }

    public function testMiddlewareStartsSession(): void
    {
        $app = $this->getApp([
            'easy-bugsnag.session_tracking.enabled' => true,
        ]);
        $expectedResponse = new Response();

        $response = $app->make(SessionTrackingMiddleware::class)
            ->handle(Request::create('/some-url'), static fn(): Response => $expectedResponse);

        self::assertSame($expectedResponse, $response);
        self::assertSame([1], $this->getRequestRecorder()->getSentSessionCounts());
    }

    public function testRequestToExcludedUrlStartsNoSession(): void
    {
        $this->getApp([
            'easy-bugsnag.session_tracking' => [
                'enabled' => true,
                'exclude_urls' => ['/notify'],
            ],
        ]);

        $this->handleRequest('/notify');

        self::assertSame([], $this->getRequestRecorder()->getSentSessionCounts());
    }

    public function testSessionsAreSentWhenQueueWorkerProcessEnds(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            $app = EonX\EasyBugsnag\Tests\Fixture\Factory\LaravelApplicationFactory::create([
                'easy-bugsnag.session_tracking' => [
                    'enabled' => true,
                    'queue_job_count_for_sessions' => true,
                ],
            ]);
            $recorder = $app->make(EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder::class);

            $app->make('queue')->push(new EonX\EasyBugsnag\Tests\Fixture\Job\SomeJob());
            $app->make('queue')->push(new EonX\EasyBugsnag\Tests\Fixture\Job\SomeJob());
            $app->make('queue')->push(new EonX\EasyBugsnag\Tests\Fixture\Job\SomeJob());

            echo json_encode($recorder->getSentSessionCounts());
            register_shutdown_function(static function () use ($recorder): void {
                echo ' -> ' . json_encode($recorder->getSentSessionCounts());
            });
            PHP);

        self::assertSame('[1] -> [1,2]', $output);
    }

    public function testSessionsAreStoredBetweenApplications(): void
    {
        $config = [
            'easy-bugsnag.session_tracking.enabled' => true,
        ];
        $this->getApp($config);
        $this->handleRequest('/notify');
        self::assertSame([1], $this->getRequestRecorder()->getSentSessionCounts());
        $nextApp = LaravelApplicationFactory::create($config);
        $nextApp->make(Kernel::class)
            ->handle(Request::create('/notify'));
        $nextRecorder = $nextApp->make(RequestRecorder::class);
        self::assertSame([], $nextRecorder->getSentSessionCounts());

        $nextApp->make(Client::class)
            ->getSessionTracker()
            ->sendSessions();

        self::assertSame([1], $nextRecorder->getSentSessionCounts());
    }

    /**
     * @param int[] $expectedSessionCounts
     */
    #[DataProvider('provideExpiryData')]
    public function testStoredSessionsExpire(int $elapsedSeconds, array $expectedSessionCounts): void
    {
        Carbon::setTestNow('2026-01-02 03:04:05');
        $app = $this->getApp([
            'easy-bugsnag.session_tracking' => [
                'cache_expires_after' => 60,
                'enabled' => true,
            ],
        ]);
        $this->handleRequest('/notify');
        $this->handleRequest('/notify');
        Carbon::setTestNow(Carbon::now()->addSeconds($elapsedSeconds));

        $app->make(Client::class)
            ->getSessionTracker()
            ->sendSessions();

        self::assertSame($expectedSessionCounts, $this->getRequestRecorder()->getSentSessionCounts());
    }
}
