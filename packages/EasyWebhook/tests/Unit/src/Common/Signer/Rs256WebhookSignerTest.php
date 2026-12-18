<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Common\Signer;

use EonX\EasyWebhook\Common\Signer\HmacSha256WebhookSigner;
use EonX\EasyWebhook\Common\Signer\Rs256WebhookSigner;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;

final class Rs256WebhookSignerTest extends AbstractUnitTestCase
{
    public function testItGivesSameSignatureAsHmacSha256Signer(): void
    {
        $sut = new Rs256WebhookSigner();

        $result = $sut->sign('{"key":"value"}', 'my-secret');

        self::assertSame(new HmacSha256WebhookSigner()->sign('{"key":"value"}', 'my-secret'), $result);
    }
}
