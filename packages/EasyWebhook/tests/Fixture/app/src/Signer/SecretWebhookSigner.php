<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Fixture\App\Signer;

use EonX\EasyWebhook\Common\Signer\WebhookSignerInterface;

final class SecretWebhookSigner implements WebhookSignerInterface
{
    public function sign(string $payload, string $secret): string
    {
        return $secret . $payload;
    }
}
