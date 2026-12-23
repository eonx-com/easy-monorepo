<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Unit\Common\ValueObject;

use EonX\EasyBatch\Common\ValueObject\BatchItemIteratorConfig;
use EonX\EasyBatch\Tests\Unit\AbstractUnitTestCase;

final class BatchItemIteratorConfigTest extends AbstractUnitTestCase
{
    public function testForCancelDisablesForDispatch(): void
    {
        $sut = BatchItemIteratorConfig::create('some-batch-id', static fn(): null => null)
            ->forDispatch()
            ->forCancel();

        self::assertTrue($sut->isForCancel());
        self::assertFalse($sut->isForDispatch());
    }

    public function testForDispatchDisablesForCancel(): void
    {
        $sut = BatchItemIteratorConfig::create('some-batch-id', static fn(): null => null)
            ->forCancel()
            ->forDispatch();

        self::assertTrue($sut->isForDispatch());
        self::assertFalse($sut->isForCancel());
    }
}
