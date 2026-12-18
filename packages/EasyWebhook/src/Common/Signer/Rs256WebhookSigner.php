<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Common\Signer;

/**
 * @deprecated Since 7.2, will be removed in 8.0. Use HmacSha256WebhookSigner instead.
 */
final class Rs256WebhookSigner implements WebhookSignerInterface
{
    public function sign(string $payload, string $secret): string
    {
        return new HmacSha256WebhookSigner()
            ->sign($payload, $secret);
    }
}
