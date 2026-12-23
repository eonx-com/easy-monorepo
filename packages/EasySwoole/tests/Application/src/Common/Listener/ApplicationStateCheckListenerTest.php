<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Common\Listener;

use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use Symfony\Component\HttpFoundation\Response;

final class ApplicationStateCheckListenerTest extends AbstractApplicationTestCase
{
    public function testItLogsCompromisedState(): void
    {
        /** @var \EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel $kernel */
        $kernel = self::bootKernel(['environment' => 'request_limits']);

        $kernel->terminate(self::createEasySwooleRequest('/some-text'), new Response());
        $kernel->terminate(self::createEasySwooleRequest('/some-text'), new Response());

        /** @var \Monolog\Handler\TestHandler $handler */
        $handler = self::getService('app.test_handler');
        self::assertTrue($handler->hasDebug('Application state compromised, stopping checks'));
    }
}
