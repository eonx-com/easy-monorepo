<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Fixture\App\Message;

use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Common\ValueObject\BatchItem;
use EonX\EasyBatch\Common\ValueObject\CurrentBatchObjectsAwareInterface;
use EonX\EasyBatch\Common\ValueObject\CurrentBatchObjectsAwareTrait;

final class BatchObjectsAwareMessage implements CurrentBatchObjectsAwareInterface
{
    use CurrentBatchObjectsAwareTrait;

    public function getCurrentBatch(): ?Batch
    {
        return $this->currentBatch;
    }

    public function getCurrentBatchItem(): ?BatchItem
    {
        return $this->currentBatchItem;
    }
}
