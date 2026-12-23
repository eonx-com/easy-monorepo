<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Fixture\App\Modifier;

use EonX\EasyHttpClient\Common\Modifier\RequestDataModifierInterface;
use EonX\EasyHttpClient\Common\ValueObject\RequestData;

final class SomeHeaderModifier implements RequestDataModifierInterface
{
    public function modifyRequestData(RequestData $data): RequestData
    {
        $options = $data->getOptions();
        $options['headers'][] = 'X-Some: some-value';

        return $data->setOptions($options);
    }
}
