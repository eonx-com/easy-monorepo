<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Unit\Common\ValueObject;

use EonX\EasyBatch\Common\Exception\BatchObjectIdRequiredException;
use EonX\EasyBatch\Common\ValueObject\BatchItem;
use EonX\EasyBatch\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class BatchItemTest extends AbstractUnitTestCase
{
    /**
     * @see testIsRetried
     */
    public static function provideIsRetriedData(): iterable
    {
        yield 'first attempt' => [
            'attempts' => 1,
            'expectedResult' => false,
        ];

        yield 'second attempt' => [
            'attempts' => 2,
            'expectedResult' => true,
        ];
    }

    public function testGetIdOrFailThrowsExceptionWhenIdIsNotSet(): void
    {
        $sut = new BatchItem();

        $this->expectException(BatchObjectIdRequiredException::class);
        $this->expectExceptionMessage(\sprintf('ID not set on batchObject "%s"', BatchItem::class));

        $sut->getIdOrFail();
    }

    #[DataProvider('provideIsRetriedData')]
    public function testIsRetried(int $attempts, bool $expectedResult): void
    {
        $sut = new BatchItem()
            ->setAttempts($attempts);

        self::assertSame($expectedResult, $sut->isRetried());
    }
}
