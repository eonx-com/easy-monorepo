<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Common\Persister;

use EonX\EasyBatch\Common\Exception\BatchObjectInvalidException;
use EonX\EasyBatch\Common\Persister\BatchPersister;
use EonX\EasyBatch\Common\Repository\BatchItemRepositoryInterface;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Common\ValueObject\MessageWrapper;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;

final class BatchPersisterTest extends AbstractApplicationTestCase
{
    public function testPersistBatchStoresDefaultOptionsOfItem(): void
    {
        self::initDatabase();
        $sut = self::getService(BatchPersister::class);

        $batch = $sut->persistBatch(new Batch()->setItems([new SomeMessage('some-message')]));

        $item = self::getService(BatchItemRepositoryInterface::class)
            ->findOrFail((string) self::getItemsData($batch)[0]['id']);
        self::assertFalse($item->isApprovalRequired());
        self::assertNull($item->getDependsOnName());
        self::assertFalse($item->isEncrypted());
        self::assertNull($item->getEncryptionKeyName());
        self::assertSame(1, $item->getMaxAttempts());
        self::assertNull($item->getMetadata());
        self::assertNull($item->getName());
    }

    public function testPersistBatchStoresOptionsOfItem(): void
    {
        self::initDatabase();
        $sut = self::getService(BatchPersister::class);
        $message = new MessageWrapper(new SomeMessage('some-message'))
            ->setApprovalRequired(true)
            ->setDependsOn('another-name')
            ->setEncrypted()
            ->setEncryptionKeyName('another-key')
            ->setMaxAttempts(5)
            ->setMetadata(['some-key' => 'some-value'])
            ->setName('some-name');

        $batch = $sut->persistBatch(new Batch()->setItems([$message]));

        $item = self::getService(BatchItemRepositoryInterface::class)
            ->findOrFail((string) self::getItemsData($batch)[0]['id']);
        self::assertSame($batch->getId(), $item->getBatchId());
        self::assertTrue($item->isApprovalRequired());
        self::assertSame('another-name', $item->getDependsOnName());
        self::assertTrue($item->isEncrypted());
        self::assertSame('another-key', $item->getEncryptionKeyName());
        self::assertSame(5, $item->getMaxAttempts());
        self::assertSame(['some-key' => 'some-value'], $item->getMetadata());
        self::assertSame('some-name', $item->getName());
        self::assertEquals(new SomeMessage('some-message'), $item->getMessage());
    }

    public function testPersistBatchThrowsExceptionWhenClassOfItemIsInvalid(): void
    {
        self::initDatabase();
        $sut = self::getService(BatchPersister::class);
        $message = new MessageWrapper(new SomeMessage('some-message'))
            ->setClass(SomeMessage::class);

        $this->expectException(BatchObjectInvalidException::class);
        $this->expectExceptionMessage(\sprintf('Class "%s" is not a batch object.', SomeMessage::class));

        $sut->persistBatch(new Batch()->setItems([$message]));
    }
}
