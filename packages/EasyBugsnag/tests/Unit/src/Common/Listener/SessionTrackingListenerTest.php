<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Listener;

use Bugsnag\Client;
use EonX\EasyBugsnag\Bundle\Enum\ConfigServiceId;
use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;

final class SessionTrackingListenerTest extends AbstractUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        /** @var \Symfony\Component\Cache\Adapter\PhpFilesAdapter $cache */
        $cache = self::getService(ConfigServiceId::SessionTrackingCache->value);
        $cache->clear();
    }

    public function testRequestToExcludedUrlStartsNoSession(): void
    {
        $this->handleRequest('/ping');

        self::assertSame([], self::getService(RequestRecorder::class)->getSentSessionCounts());
        self::assertSame([], self::getService(Client::class)->getSessionTracker()->getCurrentSession());
    }

    public function testSessionsAreCountedAcrossKernels(): void
    {
        $this->handleRequest('/notify');
        self::assertSame([1], self::getService(RequestRecorder::class)->getSentSessionCounts());
        self::ensureKernelShutdown();
        $this->handleRequest('/notify');
        self::ensureKernelShutdown();
        $this->handleRequest('/notify');
        self::assertSame([], self::getService(RequestRecorder::class)->getSentSessionCounts());

        self::getService(Client::class)->getSessionTracker()->sendSessions();

        self::assertSame([2], self::getService(RequestRecorder::class)->getSentSessionCounts());
    }
}
