<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Listener;

use ArrayObject;
use EonX\EasySwoole\Common\Enum\RequestAttribute;
use EonX\EasySwoole\Common\Listener\ApplicationStateResetListener;
use EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasySwoole\Tests\Stub\Resetter\AppStateResetterStub;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

final class ApplicationStateResetListenerTest extends AbstractUnitTestCase
{
    public function testItResetsStateByPriority(): void
    {
        /** @var \ArrayObject<int, string> $calls */
        $calls = new ArrayObject();
        $request = Request::create('/some-path');
        $request->attributes->set(RequestAttribute::EasySwooleEnabled->value, true);
        $sut = new ApplicationStateResetListener([
            new AppStateResetterStub($calls, 'last', 20),
            new AppStateResetterStub($calls, 'first', 10),
        ]);

        $sut(new TerminateEvent(new ApplicationKernel('test', false), $request, new Response()));

        self::assertSame(['first', 'last'], $calls->getArrayCopy());
    }
}
