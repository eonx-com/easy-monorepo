<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Fixture\App\Provider;

use EonX\EasyApiToken\Common\Decoder\ApiKeyDecoder;
use EonX\EasyApiToken\Common\Decoder\BasicAuthDecoder;
use EonX\EasyApiToken\Common\Decoder\BearerTokenDecoder;
use EonX\EasyApiToken\Common\Provider\AbstractFirewallAwareDecoderProvider;
use EonX\EasyApiToken\Firebase\Driver\FirebaseJwtDriver;
use EonX\EasyUtils\Common\Helper\HasPriorityTrait;

final class FirewallDecoderProvider extends AbstractFirewallAwareDecoderProvider
{
    use HasPriorityTrait;

    public function __construct(
        private readonly FirebaseJwtDriver $jwtDriver,
    ) {}

    protected function doGetDecoders(?string $firewall = null): iterable
    {
        yield match ($firewall) {
            'admin' => new BearerTokenDecoder($this->jwtDriver, 'bearer'),
            'api' => new ApiKeyDecoder('api-key'),
            default => new BasicAuthDecoder('basic'),
        };
    }

    protected function doGetDefaultDecoder(?string $firewall = null): string
    {
        return match ($firewall) {
            'admin' => 'bearer',
            'api' => 'api-key',
            default => 'basic',
        };
    }
}
