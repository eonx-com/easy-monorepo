<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Configurator;

use EonX\EasyBugsnag\Common\Configurator\SessionTrackingClientConfigurator;
use EonX\EasyBugsnag\Common\Factory\ClientFactory;
use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;

final class SessionTrackingClientConfiguratorTest extends AbstractUnitTestCase
{
    /**
     * @see testStoredSessionsExpire
     */
    public static function provideExpiryData(): iterable
    {
        yield 'default expiry, not expired' => [null, 3599, [1, 1]];

        yield 'default expiry, expired' => [null, 3601, [1]];

        yield 'custom expiry, not expired' => [60, 59, [1, 1]];

        yield 'custom expiry, expired' => [60, 61, [1]];
    }

    /**
     * @param int[] $expectedSessionCounts
     */
    #[DataProvider('provideExpiryData')]
    public function testStoredSessionsExpire(
        ?int $expiresAfter,
        int $elapsedSeconds,
        array $expectedSessionCounts,
    ): void {
        $clock = new MockClock();
        $recorder = new RequestRecorder();
        $client = new ClientFactory()
            ->setConfigurators([
                new SessionTrackingClientConfigurator(new ArrayAdapter(clock: $clock), $expiresAfter),
            ])
            ->setHttpClient($recorder->createHttpClient())
            ->create('some-api-key');
        $sessionTracker = $client->getSessionTracker();
        $sessionTracker->startSession();
        $sessionTracker->startSession();
        $clock->sleep($elapsedSeconds);

        $sessionTracker->sendSessions();

        self::assertSame($expectedSessionCounts, $recorder->getSentSessionCounts());
    }
}
