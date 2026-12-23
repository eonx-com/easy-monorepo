<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Fixture\App\Transformer;

use EonX\EasyBatch\Common\Transformer\BatchObjectTransformerInterface;
use EonX\EasyBatch\Common\ValueObject\AbstractBatchObject;
use EonX\EasyBatch\Common\ValueObject\BatchItem;

final class CustomBatchItemTransformer implements BatchObjectTransformerInterface
{
    public function instantiateForClass(?string $class = null): BatchItem
    {
        return new BatchItem()
            ->setName('some-custom-name');
    }

    public function transformToArray(AbstractBatchObject $batchObject): array
    {
        return $batchObject->toArray();
    }

    public function transformToObject(array $data): BatchItem
    {
        return $this->instantiateForClass()
            ->setId($data['id']);
    }
}
