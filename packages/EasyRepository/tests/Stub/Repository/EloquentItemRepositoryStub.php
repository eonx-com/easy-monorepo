<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Stub\Repository;

use EonX\EasyRepository\Repository\AbstractEloquentRepository;
use EonX\EasyRepository\Tests\Stub\Model\ItemModel;
use Illuminate\Database\Eloquent\Model;

final class EloquentItemRepositoryStub extends AbstractEloquentRepository
{
    protected function getModel(): Model
    {
        return new ItemModel();
    }
}
