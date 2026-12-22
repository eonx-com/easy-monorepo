<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Stub\Decoder;

use EonX\EasyApiToken\Common\Decoder\AbstractDecoder;
use EonX\EasyApiToken\Common\ValueObject\ApiKey;
use EonX\EasyApiToken\Common\ValueObject\ApiTokenInterface;
use Symfony\Component\HttpFoundation\Request;

final class QueryParamDecoderStub extends AbstractDecoder
{
    public function decode(Request $request): ?ApiTokenInterface
    {
        $apiKey = $this->getQueryParam('api_key', $request);

        return \is_string($apiKey) ? new ApiKey($apiKey) : null;
    }
}
