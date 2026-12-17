<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Common\Signer;

use EonX\EasyWebhook\Common\Signer\HmacSha256WebhookSigner;
use EonX\EasyWebhook\Common\Signer\Rs256WebhookSigner;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;

final class HmacSha256WebhookSignerTest extends AbstractUnitTestCase
{
    private const string EXPECTED_SIGNATURE = 'fbde39337b529a887fba290e322809bd8530d9ba68d2c4c869d1394cc07bd99e';

    private const string PAYLOAD = '{"key":"value"}';

    private const string SECRET = 'my-secret';

    public function testDeprecatedRs256SignerGivesSameSignature(): void
    {
        $sut = new Rs256WebhookSigner();

        $result = $sut->sign(self::PAYLOAD, self::SECRET);

        self::assertSame(self::EXPECTED_SIGNATURE, $result);
    }

    public function testItSignsPayloadWithHmacSha256(): void
    {
        $sut = new HmacSha256WebhookSigner();

        $result = $sut->sign(self::PAYLOAD, self::SECRET);

        self::assertSame(self::EXPECTED_SIGNATURE, $result);
    }
}
