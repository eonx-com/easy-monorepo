<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Unit\Common\Transformer;

use Carbon\Carbon;
use EonX\EasyBatch\Common\Enum\BatchObjectStatus;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use UnexpectedValueException;

final class BatchTransformerTest extends AbstractUnitTestCase
{
    /**
     * @see testTransformToObjectReadsDateTime
     */
    public static function provideDateTimeData(): iterable
    {
        yield 'with microseconds' => [
            'dateTime' => '2025-01-02 03:04:05.678901',
            'expectedDateTime' => '2025-01-02 03:04:05.678901 UTC',
        ];

        yield 'without microseconds' => [
            'dateTime' => '2025-01-02 03:04:05',
            'expectedDateTime' => '2025-01-02 03:04:05.000000 UTC',
        ];
    }

    /**
     * @see testTransformToObjectReadsThrowable
     */
    public static function provideThrowableData(): iterable
    {
        yield 'valid JSON' => [
            'throwable' => '{"message":"some-error"}',
            'expectedDetails' => ['message' => 'some-error'],
        ];

        yield 'invalid JSON' => [
            'throwable' => 'some-invalid-json',
            'expectedDetails' => [],
        ];
    }

    public function testTransformToObjectKeepsCarbonInstance(): void
    {
        $dateTime = new Carbon('2025-01-02 03:04:05.678901 UTC');

        $result = $this->getBatchTransformer()
            ->transformToObject(['created_at' => $dateTime, 'id' => 'some-batch-id']);

        self::assertSame($dateTime, $result->getCreatedAt());
    }

    public function testTransformToObjectReadsAllFields(): void
    {
        /** @var \EonX\EasyBatch\Common\ValueObject\Batch $result */
        $result = $this->getBatchTransformer()
            ->transformToObject([
                'cancelled' => 1,
                'cancelled_at' => '2025-01-01 00:00:00.000001',
                'class' => Batch::class,
                'created_at' => '2025-01-02 00:00:00.000002',
                'failed' => 2,
                'finished_at' => '2025-01-03 00:00:00.000003',
                'id' => 'some-batch-id',
                'metadata' => '{"some-key":"some-value"}',
                'name' => 'some-name',
                'parent_batch_item_id' => 'some-parent-item-id',
                'processed' => 6,
                'requires_approval' => 1,
                'started_at' => '2025-01-04 00:00:00.000004',
                'status' => 'processing',
                'succeeded' => 3,
                'throwable' => '{"message":"some-error"}',
                'total' => 7,
                'type' => 'some-type',
                'updated_at' => '2025-01-05 00:00:00.000005',
            ]);

        self::assertSame(1, $result->countCancelled());
        self::assertSame(2, $result->countFailed());
        self::assertSame(6, $result->countProcessed());
        self::assertSame(3, $result->countSucceeded());
        self::assertSame(7, $result->countTotal());
        self::assertSame('2025-01-01 00:00:00.000001', $result->getCancelledAt()?->format('Y-m-d H:i:s.u'));
        self::assertSame('2025-01-02 00:00:00.000002', $result->getCreatedAt()?->format('Y-m-d H:i:s.u'));
        self::assertSame('2025-01-03 00:00:00.000003', $result->getFinishedAt()?->format('Y-m-d H:i:s.u'));
        self::assertSame('2025-01-04 00:00:00.000004', $result->getStartedAt()?->format('Y-m-d H:i:s.u'));
        self::assertSame('2025-01-05 00:00:00.000005', $result->getUpdatedAt()?->format('Y-m-d H:i:s.u'));
        self::assertSame('some-batch-id', $result->getId());
        self::assertSame(['some-key' => 'some-value'], $result->getMetadata());
        self::assertSame('some-name', $result->getName());
        self::assertSame('some-parent-item-id', $result->getParentBatchItemId());
        self::assertSame(BatchObjectStatus::Processing, $result->getStatus());
        self::assertSame(['message' => 'some-error'], $result->getThrowableDetails());
        self::assertSame('some-type', $result->getType());
        self::assertTrue($result->isApprovalRequired());
    }

    #[DataProvider('provideDateTimeData')]
    public function testTransformToObjectReadsDateTime(string $dateTime, string $expectedDateTime): void
    {
        $result = $this->getBatchTransformer()
            ->transformToObject(['id' => 'some-batch-id', 'started_at' => $dateTime]);

        self::assertSame($expectedDateTime, $result->getStartedAt()?->format('Y-m-d H:i:s.u T'));
    }

    /**
     * @param array<string, string> $expectedDetails
     */
    #[DataProvider('provideThrowableData')]
    public function testTransformToObjectReadsThrowable(string $throwable, array $expectedDetails): void
    {
        $result = $this->getBatchTransformer()
            ->transformToObject(['id' => 'some-batch-id', 'throwable' => $throwable]);

        self::assertSame($expectedDetails, $result->getThrowableDetails());
    }

    public function testTransformToObjectSetsDefaults(): void
    {
        /** @var \EonX\EasyBatch\Common\ValueObject\Batch $result */
        $result = $this->getBatchTransformer()
            ->transformToObject(['id' => 'some-batch-id']);

        self::assertSame(BatchObjectStatus::Pending, $result->getStatus());
        self::assertFalse($result->isApprovalRequired());
        self::assertNull($result->getMetadata());
        self::assertNull($result->getParentBatchItemId());
        self::assertNull($result->getThrowableDetails());
        self::assertSame(0, $result->countTotal());
    }

    public function testTransformToObjectThrowsExceptionWhenMetadataIsInvalid(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Failed to decode metadata.');

        $this->getBatchTransformer()
            ->transformToObject(['id' => 'some-batch-id', 'metadata' => 'some-invalid-json']);
    }
}
