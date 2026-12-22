<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Helper;

use EonX\EasyUtils\Tests\Stub\Helper\StoppableHelperStub;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;

final class StoppableHelperTest extends AbstractUnitTestCase
{
    public function testPropagationIsNotStoppedByDefault(): void
    {
        $sut = new StoppableHelperStub();

        $result = $sut->isPropagationStopped();

        self::assertFalse($result);
    }

    public function testStopPropagationSucceeds(): void
    {
        $sut = new StoppableHelperStub();

        $sut->stopPropagation();

        self::assertTrue($sut->isPropagationStopped());
    }
}
