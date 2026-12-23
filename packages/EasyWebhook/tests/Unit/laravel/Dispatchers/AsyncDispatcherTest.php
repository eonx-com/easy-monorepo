<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Laravel\Dispatchers;

use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Trait\HttpClientUnitTestTrait;
use EonX\EasyWebhook\Bundle\Enum\ConfigServiceId;
use EonX\EasyWebhook\Common\Client\WebhookClientInterface;
use EonX\EasyWebhook\Common\Dispatcher\AsyncDispatcherInterface;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Enum\WebhookStatus;
use EonX\EasyWebhook\Common\Store\StoreInterface;
use EonX\EasyWebhook\Laravel\Jobs\SendWebhookJob;
use EonX\EasyWebhook\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Foundation\Application;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\QueueServiceProvider;
use Symfony\Component\HttpClient\MockHttpClient;

final class AsyncDispatcherTest extends AbstractLaravelTestCase
{
    use HttpClientUnitTestTrait;

    /**
     * @var \Illuminate\Queue\Events\JobProcessed[]
     */
    private array $processedJobs = [];

    public function testDispatchSkipsWebhookWithoutId(): void
    {
        $app = $this->getApp();

        $app->make(AsyncDispatcherInterface::class)
            ->dispatch(Webhook::create('https://some-url.example/webhooks'));

        self::assertSame([], $this->processedJobs);
    }

    public function testWebhookIsSentByQueuedJob(): void
    {
        $app = $this->getApp();
        self::arrangeHttpResponse(method: 'POST', url: 'https://some-url.example/webhooks');
        $webhook = Webhook::create('https://some-url.example/webhooks')
            ->id('some-webhook')
            ->maxAttempt(3);

        $app->make(WebhookClientInterface::class)
            ->sendWebhook($webhook);

        self::assertCount(1, $this->processedJobs);
        self::assertSame(SendWebhookJob::class, $this->processedJobs[0]->job->resolveName());
        self::assertSame(3, $this->processedJobs[0]->job->maxTries());
        self::assertSame(
            WebhookStatus::Success,
            $app->make(StoreInterface::class)
                ->find('some-webhook')
                ?->getStatus()
        );
    }

    private function getApp(): Application
    {
        $app = $this->getApplication([QueueServiceProvider::class], [
            'queue.connections.sync.driver' => 'sync',
            'queue.default' => 'sync',
        ]);
        $app->instance(StoreInterface::class, $this->createDoctrineDbalStore());
        $app->instance(ConfigServiceId::HttpClient->value, new MockHttpClient(new TestResponseFactory()));
        $app->make('events')
            ->listen(JobProcessed::class, function (JobProcessed $event): void {
                $this->processedJobs[] = $event;
            });

        return $app;
    }
}
