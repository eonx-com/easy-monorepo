<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\Bundle;

use EonX\EasyServerless\Health\Controller\HealthCheckController;
use EonX\EasyServerless\Messenger\Event\EnvelopeDispatchedEvent;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class EasyServerlessBundleTest extends AbstractApplicationTestCase
{
    public function testHealthCheckControllerIsNotRegisteredWhenHealthIsDisabled(): void
    {
        self::bootKernel([
            'environment' => 'test_features_disabled',
        ]);

        self::assertFalse(self::getContainer()->has(HealthCheckController::class));
    }

    public function testShutdownStrategyListenerListensToEnvelopeDispatchedEvent(): void
    {
        $listener = self::getService('easy_serverless.easy_bugsnag.shutdown_strategy_listener');

        $listeners = self::getService(EventDispatcherInterface::class)
            ->getListeners(EnvelopeDispatchedEvent::class);

        self::assertContains([$listener, '__invoke'], $listeners);
    }
}
