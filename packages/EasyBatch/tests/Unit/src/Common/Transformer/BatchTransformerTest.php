<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Unit\Common\Transformer;

use Carbon\Carbon;
use EonX\EasyBatch\Common\Enum\BatchObjectStatus;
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
