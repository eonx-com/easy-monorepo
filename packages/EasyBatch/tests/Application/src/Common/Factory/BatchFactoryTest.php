<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Common\Factory;

use EonX\EasyBatch\Common\Factory\BatchFactoryInterface;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;

final class BatchFactoryTest extends AbstractApplicationTestCase
{
    public function testCreateFromCallableCallsProviderOnlyWhenItemsAreRead(): void
    {
        $sut = self::getService(BatchFactoryInterface::class);
        $calls = 0;
        $items = [new SomeMessage('some-message')];

        $batch = $sut->createFromCallable(static function () use (&$calls, $items): iterable {
            $calls++;

            return $items;
        });
        $callsAfterCreation = $calls;
        $result = $batch->getItems();

        self::assertSame(0, $callsAfterCreation);
        self::assertSame($items, $result);
        self::assertSame(1, $calls);
    }

    public function testCreateFromIterableSetsItems(): void
    {
        $sut = self::getService(BatchFactoryInterface::class);
        $items = [new SomeMessage('some-message'), new SomeMessage('another-message')];

        $batch = $sut->createFromIterable($items);

        self::assertSame($items, $batch->getItems());
    }

    public function testCreateFromObjectSetsSingleItem(): void
    {
        $sut = self::getService(BatchFactoryInterface::class);
        $item = new SomeMessage('some-message');

        $batch = $sut->createFromObject($item);

        self::assertSame([$item], $batch->getItems());
    }
}
