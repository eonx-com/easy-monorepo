<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Application\Common\DataCollector;

use EonX\EasyWebhook\Common\DataCollector\WebhookDataCollector;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Middleware\AsyncMiddleware;
use EonX\EasyWebhook\Common\Middleware\BodyFormatterMiddleware;
use EonX\EasyWebhook\Common\Middleware\EventHeaderMiddleware;
use EonX\EasyWebhook\Common\Middleware\EventsMiddleware;
use EonX\EasyWebhook\Common\Middleware\HandleExceptionsMiddleware;
use EonX\EasyWebhook\Common\Middleware\IdHeaderMiddleware;
use EonX\EasyWebhook\Common\Middleware\LockMiddleware;
use EonX\EasyWebhook\Common\Middleware\MethodMiddleware;
use EonX\EasyWebhook\Common\Middleware\RerunMiddleware;
use EonX\EasyWebhook\Common\Middleware\ResetStoreMiddleware;
use EonX\EasyWebhook\Common\Middleware\SendAfterMiddleware;
use EonX\EasyWebhook\Common\Middleware\SendWebhookMiddleware;
use EonX\EasyWebhook\Common\Middleware\SignatureHeaderMiddleware;
use EonX\EasyWebhook\Common\Middleware\StatusAndAttemptMiddleware;
use EonX\EasyWebhook\Common\Middleware\StoreMiddleware;
use EonX\EasyWebhook\Common\Middleware\SyncRetryMiddleware;
use EonX\EasyWebhook\Tests\Application\AbstractApplicationTestCase;
use ReflectionClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class WebhookDataCollectorTest extends AbstractApplicationTestCase
{
    public function testItCollectsMiddlewareInOrderOfExecution(): void
    {
        self::bootKernel([
            'debug' => true,
            'environment' => 'test_profiler',
        ]);

        $result = self::collect()->getMiddleware();

        self::assertSame(
            [
                'class' => LockMiddleware::class,
                'filename' => new ReflectionClass(LockMiddleware::class)->getFileName(),
                'priority' => -5006,
            ],
            $result[0]
        );
        self::assertSame(
            [
                [LockMiddleware::class, -5006],
                [StoreMiddleware::class, -5005],
                [EventsMiddleware::class, -5004],
                [StatusAndAttemptMiddleware::class, -5003],
                [HandleExceptionsMiddleware::class, -5002],
                [ResetStoreMiddleware::class, -5001],
                [RerunMiddleware::class, -5000],
                [BodyFormatterMiddleware::class, 0],
                [EventHeaderMiddleware::class, 0],
                [IdHeaderMiddleware::class, 0],
                [SignatureHeaderMiddleware::class, 100],
                [MethodMiddleware::class, 5000],
                [SendAfterMiddleware::class, 5001],
                [AsyncMiddleware::class, 5002],
                [SyncRetryMiddleware::class, 5003],
                [SendWebhookMiddleware::class, 5004],
            ],
            \array_map(
                static fn(array $middleware): array => [$middleware['class'], $middleware['priority']],
                $result
            )
        );
    }

    public function testItCollectsNothingWhenClientIsNotTraceable(): void
    {
        $sut = new WebhookDataCollector(self::getWebhookClient());

        $sut->collect(new Request(), new Response());

        self::assertSame([], $sut->getMiddleware());
        self::assertSame([], $sut->getResults());
    }

    public function testItCollectsResultsOfSentWebhooks(): void
    {
        self::bootKernel([
            'debug' => true,
            'environment' => 'test_profiler',
        ]);
        self::arrangeHttpResponse(method: 'POST', url: 'https://some-url.example/webhooks', responseCode: 200);
        self::arrangeHttpResponse(method: 'POST', url: 'https://some-url.example/webhooks', responseCode: 500);
        self::arrangeHttpResponseWithTransportException(method: 'POST', url: 'https://some-url.example/webhooks');
        $client = self::getWebhookClient();
        $client->sendWebhook(Webhook::create('https://some-url.example/webhooks')->sendNow());
        $client->sendWebhook(Webhook::create('https://some-url.example/webhooks')->sendNow());
        $client->sendWebhook(Webhook::create('https://some-url.example/webhooks')->sendNow());

        $result = self::collect()->getResults();

        self::assertSame(
            [200, 500, null],
            \array_map(
                static fn(?array $response): ?int => $response['http_code'] ?? null,
                \array_column($result, 'response')
            )
        );
        self::assertSame(
            [false, true, true],
            \array_map(
                static fn(mixed $throwable): bool => $throwable !== null,
                \array_column($result, 'throwable')
            )
        );
        self::assertCount(3, \array_column($result, 'webhook'));
    }

    private static function collect(): WebhookDataCollector
    {
        /** @var \Symfony\Component\HttpKernel\Profiler\Profiler $profiler */
        $profiler = self::getService('profiler');
        /** @var \EonX\EasyWebhook\Common\DataCollector\WebhookDataCollector $collector */
        $collector = $profiler->collect(new Request(), new Response())
            ?->getCollector(WebhookDataCollector::class);

        return $collector;
    }
}
