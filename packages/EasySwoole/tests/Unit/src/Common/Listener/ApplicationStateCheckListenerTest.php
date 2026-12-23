<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Listener;

use EonX\EasySwoole\Common\Checker\RequestLimitsChecker;
use EonX\EasySwoole\Common\Enum\RequestAttribute;
use EonX\EasySwoole\Common\Listener\ApplicationStateCheckListener;
use EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

final class ApplicationStateCheckListenerTest extends AbstractUnitTestCase
{
    public function testItIgnoresRequestWithoutEasySwoole(): void
    {
        $request = Request::create('/some-path');
        $sut = new ApplicationStateCheckListener([new RequestLimitsChecker(1, 1)]);

        $sut(self::createEvent($request));

        self::assertFalse($request->attributes->has('easy_swoole_app_state_compromised'));
    }

    public function testItMarksRequestWhenOnlyLastCheckerFindsCompromisedState(): void
    {
        $request = self::createEasySwooleRequest();
        $sut = new ApplicationStateCheckListener([
            new RequestLimitsChecker(2, 2, 10),
            new RequestLimitsChecker(1, 1, 20),
        ]);

        $sut(self::createEvent($request));

        self::assertTrue($request->attributes->get('easy_swoole_app_state_compromised'));
    }

    public function testItMarksRequestWhenStateIsCompromised(): void
    {
        $handler = new TestHandler();
        $request = self::createEasySwooleRequest();
        $lastChecker = new RequestLimitsChecker(2, 2, 20);
        $sut = new ApplicationStateCheckListener([
            $lastChecker,
            new RequestLimitsChecker(1, 1, 10),
        ], new Logger('test', [$handler]));

        $sut(self::createEvent($request));

        self::assertTrue($request->attributes->get('easy_swoole_app_state_compromised'));
        self::assertTrue($handler->hasDebug([
            'message' => 'Application state compromised, stopping checks',
            'context' => [
                'appStateChecker' => RequestLimitsChecker::class,
            ],
        ]));
        // The first call for this checker, because the listener stopped before it
        self::assertFalse($lastChecker->isApplicationStateCompromised());
    }

    public function testItSkipsRequestWhenStateIsNotCompromised(): void
    {
        $request = self::createEasySwooleRequest();
        $sut = new ApplicationStateCheckListener([new RequestLimitsChecker(2, 2)]);

        $sut(self::createEvent($request));

        self::assertFalse($request->attributes->has('easy_swoole_app_state_compromised'));
    }

    private static function createEasySwooleRequest(): Request
    {
        $request = Request::create('/some-path');
        $request->attributes->set(RequestAttribute::EasySwooleEnabled->value, true);

        return $request;
    }

    private static function createEvent(Request $request): TerminateEvent
    {
        return new TerminateEvent(new ApplicationKernel('test', false), $request, new Response());
    }
}
