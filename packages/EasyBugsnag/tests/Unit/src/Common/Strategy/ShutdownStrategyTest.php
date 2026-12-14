<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Strategy;

use Bugsnag\Client;
use Bugsnag\Configuration;
use Bugsnag\Shutdown\ShutdownStrategyInterface;
use Closure;
use Composer\InstalledVersions;
use EonX\EasyBugsnag\Common\Listener\ShutdownStrategyListener;
use EonX\EasyBugsnag\Common\Strategy\ShutdownStrategy;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Psr7\Response;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use Symfony\Component\Process\PhpProcess;
use TypeError;
use WeakReference;

final class ShutdownStrategyTest extends AbstractUnitTestCase
{
    /**
     * @var string[]
     */
    private array $messages = [];

    /**
     * @see testItFlushesTheClientWithAQueuedReport
     */
    public static function provideRegistrationOrder(): iterable
    {
        yield 'empty client last' => [true];

        yield 'empty client first' => [false];
    }

    public function testItFlushesAndClearsEachClientOnce(): void
    {
        $strategy = new ShutdownStrategy();
        $strategy->shutdown();
        $calls = ['first' => [], 'second' => []];
        foreach (\array_keys($calls) as $name) {
            $client = $this->createMock(Client::class);
            $client->expects(self::once())->method('registerMiddleware');
            $client->method('flush')
                ->willReturnCallback(static function () use (&$calls, $name): void {
                    $calls[$name][] = 'flush';
                });
            $client->method('clearBreadcrumbs')
                ->willReturnCallback(static function () use (&$calls, $name): void {
                    $calls[$name][] = 'clear';
                });
            $strategy->registerShutdownStrategy($client);
            $strategy->registerShutdownStrategy($client);
        }

        $strategy->shutdown();

        self::assertSame(['flush', 'clear'], $calls['first']);
        self::assertSame(['flush', 'clear'], $calls['second']);
    }

    public function testItFlushesRemainingClientsBeforeRethrowingTheFirstFailure(): void
    {
        $strategy = new ShutdownStrategy();
        $firstFailure = new TypeError('flush');
        $failures = ['flush' => $firstFailure, 'clearBreadcrumbs' => new LogicException('cleanup')];
        $attempts = ['flush' => 0, 'clearBreadcrumbs' => 0];
        foreach ($failures as $method => $failure) {
            $client = $this->createStub(Client::class);
            $client->method($method)
                ->willReturnCallback(static function () use (&$attempts, $method, $failure): void {
                    if (++$attempts[$method] === 1) {
                        throw $failure;
                    }
                });
            $strategy->registerShutdownStrategy($client);
        }
        unset($client);
        $this->createClient($strategy)
            ->notifyError('Error', 'healthy');

        try {
            $strategy->shutdown();
            self::fail('Expected the first client failure.');
        } catch (TypeError $error) {
            self::assertSame($firstFailure, $error);
        }

        $this->assertMessages('healthy');
        \gc_collect_cycles();
        $strategy->shutdown();
        self::assertSame(['flush' => 2, 'clearBreadcrumbs' => 2], $attempts);
        $this->assertMessages('healthy');
    }

    #[DataProvider('provideRegistrationOrder')]
    public function testItFlushesTheClientWithAQueuedReport(bool $emptyClientLast): void
    {
        $strategy = new ShutdownStrategy();
        if ($emptyClientLast === false) {
            $this->createClient($strategy);
        }

        $this->createClient($strategy)
            ->notifyError('Error', 'queued');
        if ($emptyClientLast) {
            $this->createClient($strategy);
        }

        \gc_collect_cycles();
        $this->assertMessages();
        $strategy->shutdown();
        $this->assertMessages('queued');
        $strategy->shutdown();
        $this->assertMessages('queued');
    }

    public function testItIgnoresNestedShutdownDuringDelivery(): void
    {
        $strategy = new ShutdownStrategy();
        $other = $this->createClient($strategy);
        $client = $this->createClient($strategy, function () use ($other, $strategy): void {
            if (\count($this->messages) === 1) {
                $other->notifyError('Error', 'nested', $strategy->shutdown(...));
            }
        });
        $client->notifyError('Error', 'original');

        $strategy->shutdown();
        $strategy->shutdown();
        $this->assertMessages('original', 'nested');
        $strategy->shutdown();
        $this->assertMessages('original', 'nested');
    }

    public function testItKeepsAClientWithAReportQueuedBeforeRegistration(): void
    {
        $strategy = new ShutdownStrategy();
        $client = $this->createClient($this->createStub(ShutdownStrategyInterface::class));
        $client->notifyError('Error', 'before registration');
        $strategy->registerShutdownStrategy($client);
        $reference = WeakReference::create($client);
        unset($client);
        \gc_collect_cycles();

        $strategy->shutdown();
        $this->assertMessages('before registration');
        \gc_collect_cycles();
        self::assertNull($reference->get());
    }

    public function testItKeepsANewReportUntilTheNextWorkerEvent(): void
    {
        $strategy = new ShutdownStrategy();
        $listener = new ShutdownStrategyListener($strategy);
        $first = $this->createClient($strategy);
        $second = $this->createClient($strategy);
        $first->notifyError('Error', 'first');
        $listener();
        $this->assertMessages('first');

        $first->notifyError('Error', 'second');
        $second->notifyError('Error', 'third');
        $reference = WeakReference::create($first);
        unset($first);
        \gc_collect_cycles();
        $listener();
        $this->assertMessages('first', 'second', 'third');

        \gc_collect_cycles();
        self::assertNull($reference->get());
        $listener();
        $this->assertMessages('first', 'second', 'third');
    }

    public function testItKeepsAReportCreatedDuringBreadcrumbCleanup(): void
    {
        $strategy = new ShutdownStrategy();
        $client = $this->createClient($strategy);
        $client->leaveBreadcrumb('cleanup', null, [
            'resource' => new readonly class ($client) {
                public function __construct(
                    private Client $client,
                ) {}

                public function __destruct()
                {
                    $this->client->notifyError('Error', 'during cleanup');
                }
            },
        ]);
        $strategy->shutdown();
        $reference = WeakReference::create($client);
        unset($client);

        $this->assertNextFlush($strategy, $reference, 'during cleanup');
    }

    public function testItKeepsAReportQueuedAfterShutdownInANotificationCallback(): void
    {
        $strategy = new ShutdownStrategy();
        $client = $this->createClient($strategy);
        $client->notifyError('Error', 'after shutdown', $strategy->shutdown(...));
        $reference = WeakReference::create($client);
        unset($client);

        $this->assertNextFlush($strategy, $reference, 'after shutdown');
    }

    public function testItKeepsAReportQueuedWhileFlushingAnotherClient(): void
    {
        $strategy = new ShutdownStrategy();
        $first = $this->createClient($strategy);
        $reference = WeakReference::create($first);
        $second = $this->createStub(Client::class);
        $second->method('flush')
            ->willReturnCallback(static function () use (&$first): void {
                $first?->notifyError('Error', 'during flush');
                $first = null;
            });
        $strategy->registerShutdownStrategy($second);

        $strategy->shutdown();
        $this->assertNextFlush($strategy, $reference, 'during flush');
    }

    public function testItPropagatesClientExceptions(): void
    {
        $strategy = new ShutdownStrategy();
        $client = $this->createStub(Client::class);
        $calls = [];
        foreach (['flush', 'clearBreadcrumbs'] as $method) {
            $client->method($method)
                ->willReturnCallback(static function () use (&$calls, $method): void {
                    static $failed = false;

                    $calls[] = $method;
                    if ($failed === false) {
                        $failed = true;

                        throw new LogicException($method);
                    }
                });
        }
        $strategy->registerShutdownStrategy($client);

        $exceptions = [];
        for ($i = 0; $i < 2; ++$i) {
            try {
                $strategy->shutdown();
            } catch (LogicException $exception) {
                $exceptions[] = $exception->getMessage();
            }
        }

        self::assertSame(['flush', 'clearBreadcrumbs'], $exceptions);
        self::assertSame(['flush', 'flush', 'clearBreadcrumbs'], $calls);

        $this->createClient($strategy)
            ->notifyError('Error', 'after exceptions');
        $strategy->shutdown();
        $this->assertMessages('after exceptions');
    }

    public function testItRegistersOneShutdownFunctionEvenAfterAllClientsAreReleased(): void
    {
        $process = new PhpProcess(<<<'PHP'
            <?php
            ini_set('display_errors', 'stderr');
            require 'vendor/autoload.php';

            $strategy = new EonX\EasyBugsnag\Common\Strategy\ShutdownStrategy();
            $client = new Bugsnag\Client(new Bugsnag\Configuration('first'), null, null, $strategy);
            $strategy->registerShutdownStrategy($client);
            $strategy->shutdown();
            unset($client);
            gc_collect_cycles();

            $last = new class (new Bugsnag\Configuration('last'), null, null, $strategy) extends Bugsnag\Client {
                public function flush(): void { echo 'flush '; }
                public function clearBreadcrumbs(): void { echo 'clear'; }
            };
            PHP, InstalledVersions::getRootPackage()['install_path']);
        $process->mustRun();

        self::assertSame('flush clear', $process->getOutput());
    }

    private function assertMessages(string ...$expected): void
    {
        self::assertEqualsCanonicalizing($expected, $this->messages);
    }

    /**
     * @param \WeakReference<\Bugsnag\Client> $reference
     */
    private function assertNextFlush(ShutdownStrategy $strategy, WeakReference $reference, string $message): void
    {
        $this->assertMessages();
        \gc_collect_cycles();
        $strategy->shutdown();
        $this->assertMessages($message);
        \gc_collect_cycles();
        self::assertNull($reference->get());
        $strategy->shutdown();
        $this->assertMessages($message);
    }

    private function createClient(ShutdownStrategyInterface $strategy, ?Closure $onSend = null): Client
    {
        $http = new GuzzleClient([
            'handler' => function (RequestInterface $request) use ($onSend): FulfilledPromise {
                /** @var array{events: list<array{exceptions: non-empty-list<array{message: string}>}>} $payload */
                $payload = \json_decode((string) $request->getBody(), true, flags: \JSON_THROW_ON_ERROR);
                foreach ($payload['events'] as $event) {
                    $this->messages[] = $event['exceptions'][0]['message'];
                }

                $onSend?->__invoke();

                return new FulfilledPromise(new Response());
            },
        ]);

        $config = new Configuration('test-api-key');
        $config->setBatchSending(true);

        return new Client($config, null, $http, $strategy);
    }
}
