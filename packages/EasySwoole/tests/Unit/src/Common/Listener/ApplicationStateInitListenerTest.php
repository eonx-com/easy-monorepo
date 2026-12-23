<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Listener;

use ArrayObject;
use EonX\EasySwoole\Common\Enum\RequestAttribute;
use EonX\EasySwoole\Common\Listener\ApplicationStateInitListener;
use EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasySwoole\Tests\Stub\Initializer\AppStateInitializerStub;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ApplicationStateInitListenerTest extends AbstractUnitTestCase
{
    public function testItIgnoresRequestWithoutEasySwoole(): void
    {
        /** @var \ArrayObject<int, string> $calls */
        $calls = new ArrayObject();
        $sut = new ApplicationStateInitListener([new AppStateInitializerStub($calls, 'some')]);

        $sut(self::createEvent(Request::create('/some-path')));

        self::assertCount(0, $calls);
    }

    public function testItInitializesStateByPriority(): void
    {
        /** @var \ArrayObject<int, string> $calls */
        $calls = new ArrayObject();
        $request = Request::create('/some-path');
        $request->attributes->set(RequestAttribute::EasySwooleEnabled->value, true);
        $sut = new ApplicationStateInitListener([
            new AppStateInitializerStub($calls, 'last', 20),
            new AppStateInitializerStub($calls, 'first', 10),
        ]);

        $sut(self::createEvent($request));

        self::assertSame(['first', 'last'], $calls->getArrayCopy());
    }

    private static function createEvent(Request $request): RequestEvent
    {
        return new RequestEvent(
            new ApplicationKernel('test', false),
            $request,
            HttpKernelInterface::MAIN_REQUEST
        );
    }
}
