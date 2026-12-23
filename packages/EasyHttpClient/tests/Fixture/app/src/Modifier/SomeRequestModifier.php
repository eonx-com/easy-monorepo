<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Fixture\App\Modifier;

use EonX\EasyHttpClient\Common\Modifier\RequestDataModifierInterface;
use EonX\EasyHttpClient\Common\ValueObject\RequestData;

final class SomeRequestModifier implements RequestDataModifierInterface
{
    public function modifyRequestData(RequestData $data): RequestData
    {
        return new RequestData(
            method: 'DELETE',
            options: [
                'headers' => [
                    'X-Some' => 'some-value',
                ],
            ],
            sentAt: $data->getSentAt(),
            url: 'https://another.eonx.com/'
        );
    }
}
