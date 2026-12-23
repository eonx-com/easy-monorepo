<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Application\Common\Command;

use Carbon\CarbonImmutable;
use EonX\EasyWebhook\Common\Command\SendDueWebhooksCommand;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Exception\InvalidDateTimeException;
use EonX\EasyWebhook\Common\Store\StoreInterface;
use EonX\EasyWebhook\Messenger\Message\SendWebhookMessage;
use EonX\EasyWebhook\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class SendDueWebhooksCommandTest extends AbstractApplicationTestCase
{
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
        $sut = self::createCommandTester();

        $result = $sut->execute([]);

        self::assertSame(Command::FAILURE, $result);
        self::assertStringContainsString('does not implement', $sut->getDisplay());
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
        self::bootKernel([
            'environment' => 'test_doctrine_store',
        ]);
        self::createDoctrineTables();
        self::storeWebhooks([
            '2025-12-31 09:00:00',
            '2025-12-31 10:00:00',
            '2025-12-31 11:00:00',
            '2026-01-02 00:30:00',
        ], $sendAfterTimezone);
        $sut = self::createCommandTester();

        $result = $sut->execute($options);

        self::assertSame(Command::SUCCESS, $result);
        self::assertStringContainsString(
            \sprintf('Sent %d due webhooks', \count($expectedWebhookIds)),
            $sut->getDisplay()
        );
        self::assertEqualsCanonicalizing(
            $expectedWebhookIds,
            \array_map(
                static fn(SendWebhookMessage $message): string => $message->getWebhookId(),
                self::getMessagesSentToTransport('async', SendWebhookMessage::class)
            )
        );
        /** @var \EonX\EasyWebhook\Tests\Fixture\App\Store\PageSizeRecordingStore $store */
        $store = self::getService(StoreInterface::class);
        self::assertSame([$expectedPageSize], $store->getPageSizes());
    }

    public function testItThrowsExceptionWhenSendAfterIsInvalid(): void
    {
        self::bootKernel([
            'environment' => 'test_doctrine_store',
        ]);
        $sut = self::createCommandTester();

        $this->expectException(InvalidDateTimeException::class);
        $this->expectExceptionMessage('Invalid DateTime provided, "some-invalid-date"');

        $sut->execute([
            '--sendAfter' => 'some-invalid-date',
        ]);
    }

    private static function createCommandTester(): CommandTester
    {
        return new CommandTester(self::getService(SendDueWebhooksCommand::class));
    }

    /**
     * @param string[] $sendAfterDates
     */
    private static function storeWebhooks(array $sendAfterDates, string $sendAfterTimezone): void
    {
        $store = self::getService(StoreInterface::class);

        foreach ($sendAfterDates as $index => $sendAfter) {
            $store->store(
                Webhook::create('https://some-url.example/webhooks')
                    ->id('some-webhook-' . $index)
                    ->sendAfter(CarbonImmutable::parse($sendAfter, $sendAfterTimezone))
            );
        }
    }
}
