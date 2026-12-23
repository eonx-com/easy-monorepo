<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Stub\Modifier;

use EonX\EasyHttpClient\Common\Modifier\RequestDataModifierInterface;
use EonX\EasyHttpClient\Common\ValueObject\RequestData;

final class RequestDataModifierStub implements RequestDataModifierInterface
{
    private int $calls = 0;

    public function getCalls(): int
    {
        return $this->calls;
    }

    public function modifyRequestData(RequestData $data): RequestData
    {
        $this->calls++;

        return $data;
    }
}
