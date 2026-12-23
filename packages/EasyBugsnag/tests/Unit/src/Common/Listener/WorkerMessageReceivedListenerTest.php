<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Listener;

use Bugsnag\Client;
use Carbon\Carbon;
use EonX\EasyBugsnag\Common\Listener\WorkerMessageReceivedListener;
use EonX\EasyBugsnag\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyUtils\SensitiveData\Sanitizer\SensitiveDataSanitizerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use stdClass;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ErrorDetailsStamp;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;

final class WorkerMessageReceivedListenerTest extends AbstractUnitTestCase
{
    private string $timezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone = \date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        \date_default_timezone_set($this->timezone);

        parent::tearDown();
    }

    /**
     * @see testItKeepsOnlyExceptionClassAndCodeOfErrorDetailsStamp
     */
    public static function provideIsSanitizerEnabled(): iterable
    {
        yield 'with sanitizer' => [true];

        yield 'without sanitizer' => [false];
    }

    public function testEachReportHasDataOfItsOwnMessage(): void
    {
        \date_default_timezone_set('Asia/Dubai');
        Carbon::setTestNow('2026-01-02 03:04:05.678901 UTC');
        $application = new Application(self::bootKernel(['environment' => 'worker_info']));
        $messageBus = self::getService(MessageBusInterface::class);
        $messageBus->dispatch(new SomeMessage('first-message'));
        $messageBus->dispatch(new SomeMessage('second-message'));

        new CommandTester($application->find('messenger:consume'))
            ->execute(['receivers' => ['async'], '--limit' => 2, '--no-reset' => null, '--time-limit' => 10]);

        $reports = self::getService(RequestRecorder::class)->getReports();
        self::assertCount(2, $reports);
        self::assertStringContainsString('first-message', $reports[0]['metaData']['worker']['Message']);
        self::assertStringContainsString('second-message', $reports[1]['metaData']['worker']['Message']);
        self::assertStringNotContainsString('first-message', $reports[1]['metaData']['worker']['Message']);
        self::assertSame('async', $reports[1]['metaData']['worker']['Receiver Name']);
        self::assertSame('2026-01-02 03:04:05.678901', $reports[1]['metaData']['worker']['Received At']);
    }

    public function testItCapsExpandedDepth(): void
    {
        $client = self::getService(Client::class);
        $listener = new WorkerMessageReceivedListener(
            $client,
            self::getService(SensitiveDataSanitizerInterface::class)
        );
        $message = (object) [
            'name' => 'level-11',
        ];
        for ($level = 10; $level > 0; --$level) {
            $message = (object) [
                'child' => $message,
                'name' => 'level-' . $level,
            ];
        }

        $listener(new WorkerMessageReceivedEvent(new Envelope($message), 'async'));

        $dump = $this->getWorkerMetadata($client)['Message'];
        self::assertStringContainsString('level-10', $dump);
        self::assertStringNotContainsString('level-11', $dump);
    }

    public function testItCapsExpandedItems(): void
    {
        $client = self::getService(Client::class);
        $listener = new WorkerMessageReceivedListener(
            $client,
            self::getService(SensitiveDataSanitizerInterface::class)
        );

        $message = new stdClass();
        $message->items = \array_fill(0, 3000, ['id' => 1]);
        $listener(new WorkerMessageReceivedEvent(new Envelope($message), 'async'));

        self::assertStringContainsString('truncated', $this->getWorkerMetadata($client)['Message']);
    }

    public function testItDumpsWithoutMaskingWhenSanitizerIsNull(): void
    {
        $client = self::getService(Client::class);
        $listener = new WorkerMessageReceivedListener($client);

        $message = new stdClass();
        $message->password = 'super-secret';
        $listener(new WorkerMessageReceivedEvent(new Envelope($message), 'async'));

        $worker = $this->getWorkerMetadata($client);
        self::assertStringContainsString('super-secret', $worker['Message']);
        self::assertSame('async', $worker['Receiver Name']);
    }

    public function testItExpandsEachObjectOnce(): void
    {
        $client = self::getService(Client::class);
        $listener = new WorkerMessageReceivedListener(
            $client,
            self::getService(SensitiveDataSanitizerInterface::class)
        );

        $message = new stdClass();
        $message->self = $message;
        $message->password = 'super-secret';
        $listener(new WorkerMessageReceivedEvent(new Envelope($message), 'async'));

        $dump = $this->getWorkerMetadata($client)['Message'];
        self::assertSame(1, \substr_count($dump, '@class'));
        self::assertStringNotContainsString('super-secret', $dump);
    }

    #[DataProvider('provideIsSanitizerEnabled')]
    public function testItKeepsOnlyExceptionClassAndCodeOfErrorDetailsStamp(bool $isSanitizerEnabled): void
    {
        $client = self::getService(Client::class);
        $listener = new WorkerMessageReceivedListener(
            $client,
            $isSanitizerEnabled ? self::getService(SensitiveDataSanitizerInterface::class) : null
        );
        $stamp = ErrorDetailsStamp::create(new RuntimeException(
            'Checkout failed',
            1062,
            new RuntimeException('DETAIL:  Key (email)=(john@example.com) already exists.')
        ));
        $anotherStamp = ErrorDetailsStamp::create(new RuntimeException('Refund failed'));

        $listener(new WorkerMessageReceivedEvent(new Envelope(new stdClass(), [$stamp, $anotherStamp]), 'async'));

        $stamps = $this->getWorkerMetadata($client)['Stamps'];
        self::assertStringContainsString(ErrorDetailsStamp::class, $stamps);
        self::assertStringContainsString(RuntimeException::class, $stamps);
        self::assertStringContainsString('1062', $stamps);
        self::assertStringNotContainsString('Checkout failed', $stamps);
        self::assertStringNotContainsString('Refund failed', $stamps);
        self::assertStringNotContainsString('john@example.com', $stamps);
    }

    public function testItKeepsPrivatePropertiesAndClassNameWhenMasking(): void
    {
        $client = self::getService(Client::class);
        $listener = new WorkerMessageReceivedListener(
            $client,
            self::getService(SensitiveDataSanitizerInterface::class)
        );

        $message = new readonly class ('super-secret') {
            public function __construct(
                private string $password,
            ) {}

            public function getPassword(): string
            {
                return $this->password;
            }
        };
        $listener(new WorkerMessageReceivedEvent(
            new Envelope($message, [new TransportMessageIdStamp('9001')]),
            'async'
        ));

        $worker = $this->getWorkerMetadata($client);
        self::assertStringContainsString('@class', $worker['Message']);
        self::assertStringContainsString('password', $worker['Message']);
        self::assertStringNotContainsString('super-secret', $worker['Message']);
        self::assertStringContainsString('9001', $worker['Stamps']);
    }

    public function testItMasksCardNumberByValue(): void
    {
        $client = self::getService(Client::class);
        $listener = new WorkerMessageReceivedListener(
            $client,
            self::getService(SensitiveDataSanitizerInterface::class)
        );

        $message = new stdClass();
        // Luhn-valid test card — masked by value, not by key
        $message->reference = '4111111111111111';
        $listener(new WorkerMessageReceivedEvent(new Envelope($message), 'async'));

        self::assertStringNotContainsString('4111111111111111', $this->getWorkerMetadata($client)['Message']);
    }

    public function testItMasksSensitiveKeysInDumpedMessage(): void
    {
        $client = self::getService(Client::class);
        $listener = new WorkerMessageReceivedListener(
            $client,
            self::getService(SensitiveDataSanitizerInterface::class)
        );

        $message = new stdClass();
        $message->password = 'super-secret';
        $listener(new WorkerMessageReceivedEvent(new Envelope($message), 'async'));

        self::assertStringNotContainsString('super-secret', $this->getWorkerMetadata($client)['Message']);
    }

    /**
     * @return array<string, string>
     */
    private function getWorkerMetadata(Client $client): array
    {
        $client->notifyError('test', 'test');

        /** @var \Bugsnag\HttpClient $httpClient */
        $httpClient = self::getPrivatePropertyValue($client, 'http');
        /** @var \Bugsnag\Report[] $reports */
        $reports = self::getPrivatePropertyValue($httpClient, 'queue');

        return $reports[0]->getMetaData()['worker'];
    }
}
