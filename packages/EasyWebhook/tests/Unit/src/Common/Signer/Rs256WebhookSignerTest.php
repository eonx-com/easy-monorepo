<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Common\Signer;

use EonX\EasyWebhook\Common\Signer\Rs256WebhookSigner;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;

final class Rs256WebhookSignerTest extends AbstractUnitTestCase
{
    public function testItGivesSameSignatureAsHmacSha256Signer(): void
    {
        $sut = new Rs256WebhookSigner();

        $result = $sut->sign('{"key":"value"}', 'my-secret');

        self::assertSame('fbde39337b529a887fba290e322809bd8530d9ba68d2c4c869d1394cc07bd99e', $result);
    }
}
