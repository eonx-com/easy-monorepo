<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Laravel\Commands;

use Carbon\CarbonImmutable;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Exception\InvalidDateTimeException;
use EonX\EasyWebhook\Common\Store\NullStore;
use EonX\EasyWebhook\Common\Store\StoreInterface;
use EonX\EasyWebhook\Laravel\Jobs\SendWebhookJob;
use EonX\EasyWebhook\Tests\Fixture\App\Store\PageSizeRecordingStore;
use EonX\EasyWebhook\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Queue\QueueServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Command\Command;

final class SendDueWebhooksCommandTest extends AbstractLaravelTestCase
{
    private const string COMMAND = 'easy-webhooks:send-due-webhooks';

    protected function tearDown(): void
    {
        ConsoleApplication::forgetBootstrappers();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    /**
     * @see testItSendsOnlyDueWebhooks
     */
    public static function provideOptions(): iterable
    {
        yield 'No options' => [
            'sendAfterTimezone' => 'UTC',
            'options' => [],
            'expectedWebhookIds' => ['some-webhook-0', 'some-webhook-1', 'some-webhook-2'],
            'expectedPageSize' => 15,
        ];

        yield 'Bulk smaller than the number of due webhooks' => [
            'sendAfterTimezone' => 'UTC',
            'options' => [
                '--bulk' => '2',
            ],
            'expectedWebhookIds' => ['some-webhook-0', 'some-webhook-1', 'some-webhook-2'],
            'expectedPageSize' => 2,
        ];

        yield 'Send after' => [
            'sendAfterTimezone' => 'UTC',
            'options' => [
                '--sendAfter' => '2025-12-31 11:00:00',
            ],
            'expectedWebhookIds' => ['some-webhook-0', 'some-webhook-1'],
            'expectedPageSize' => 15,
        ];

        yield 'Timezone ahead of UTC' => [
            'sendAfterTimezone' => 'Pacific/Kiritimati',
            'options' => [
                '--timezone' => 'Pacific/Kiritimati',
            ],
            'expectedWebhookIds' => ['some-webhook-0', 'some-webhook-1', 'some-webhook-2', 'some-webhook-3'],
            'expectedPageSize' => 15,
        ];
    }

    public function testItFailsWhenStoreDoesNotSupportSendAfter(): void
    {
        $sut = $this->createConsoleApplication();

        $result = $sut->call(self::COMMAND);

        self::assertSame(Command::FAILURE, $result);
        self::assertStringContainsString(
            \sprintf('Store "%s" does not implement', NullStore::class),
            $sut->output()
        );
    }

    /**
     * @param array<string, string> $options
     * @param string[] $expectedWebhookIds
     */
    #[DataProvider('provideOptions')]
    public function testItSendsOnlyDueWebhooks(
        string $sendAfterTimezone,
        array $options,
        array $expectedWebhookIds,
        int $expectedPageSize,
    ): void {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-01-01 12:00:00', 'UTC'));
        $store = new PageSizeRecordingStore($this->createDoctrineDbalStore());
        $sut = $this->createConsoleApplication($store);
        $sendAfterDates = [
            '2025-12-31 09:00:00',
            '2025-12-31 10:00:00',
            '2025-12-31 11:00:00',
            '2026-01-02 00:30:00',
        ];

        foreach ($sendAfterDates as $index => $sendAfter) {
            $store->store(
                Webhook::create('https://some-url.example/webhooks')
                    ->id('some-webhook-' . $index)
                    ->sendAfter(CarbonImmutable::parse($sendAfter, $sendAfterTimezone))
            );
        }

        $result = $sut->call(self::COMMAND, $options);

        self::assertSame(Command::SUCCESS, $result);
        self::assertStringContainsString(
            \sprintf('Sent %d due webhooks', \count($expectedWebhookIds)),
            $sut->output()
        );
        self::assertEqualsCanonicalizing($expectedWebhookIds, $this->getQueuedWebhookIds());
        self::assertSame([$expectedPageSize], $store->getPageSizes());
    }

    public function testItThrowsExceptionWhenSendAfterIsInvalid(): void
    {
        $sut = $this->createConsoleApplication($this->createDoctrineDbalStore());

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessage('Invalid DateTime provided, "some-invalid-date"');

        $sut->call(self::COMMAND, [
            '--sendAfter' => 'some-invalid-date',
        ]);
    }

    private function createConsoleApplication(?StoreInterface $store = null): ConsoleApplication
    {
        $app = $this->getApplication([DatabaseServiceProvider::class, QueueServiceProvider::class], [
            'database.connections.sqlite' => [
                'database' => ':memory:',
                'driver' => 'sqlite',
            ],
            'database.default' => 'sqlite',
            'queue.connections.database' => [
                'driver' => 'database',
                'queue' => 'default',
                'table' => 'jobs',
            ],
            'queue.default' => 'database',
        ]);
        $app->make('db')
            ->connection()
            ->getSchemaBuilder()
            ->create('jobs', static function (Blueprint $table): void {
                $table->id();
                $table->string('queue');
                $table->text('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')
                    ->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });

        if ($store !== null) {
            $app->instance(StoreInterface::class, $store);
        }

        return new ConsoleApplication($app, $app->make('events'), 'some-version');
    }

    /**
     * @return string[]
     */
    private function getQueuedWebhookIds(): array
    {
        $webhookIds = [];

        $payloads = $this->getApplication()
            ->make('db')
            ->table('jobs')
            ->pluck('payload');

        foreach ($payloads as $payload) {
            /** @var array{data: array{commandName: string}} $data */
            $data = \json_decode((string) $payload, true);
            self::assertSame(SendWebhookJob::class, $data['data']['commandName']);
            $webhookIds[] = (string) \preg_replace('/^.*(some-webhook-\d).*$/s', '$1', (string) $payload);
        }

        return $webhookIds;
    }
}
