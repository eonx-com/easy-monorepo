<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\Laravel;

use EonX\EasyApiToken\Bundle\Enum\ConfigTag;
use EonX\EasyApiToken\Common\Decoder\BasicAuthDecoder;
use EonX\EasyApiToken\Common\Decoder\DecoderInterface;
use EonX\EasyApiToken\Common\Exception\InvalidDefaultDecoderException;
use EonX\EasyApiToken\Common\Factory\ApiTokenDecoderFactoryInterface;
use EonX\EasyApiToken\Laravel\EasyApiTokenServiceProvider;
use EonX\EasyApiToken\Tests\Stub\Provider\DecoderProviderStub;

final class EasyApiTokenServiceProviderTest extends AbstractLaravelTestCase
{
    public function testRegister(): void
    {
        $app = $this->getApplication();

        $app->singleton(DecoderProviderStub::class);
        $app->tag(DecoderProviderStub::class, [ConfigTag::DecoderProvider->value]);
        $app->register(EasyApiTokenServiceProvider::class);

        self::assertInstanceOf(
            ApiTokenDecoderFactoryInterface::class,
            $app->get(ApiTokenDecoderFactoryInterface::class)
        );
        self::assertInstanceOf(BasicAuthDecoder::class, $app->get(DecoderInterface::class));
    }

    public function testResolveDecoderThrowsWithoutDecoderProviders(): void
    {
        $app = $this->getApplication();
        $app->register(EasyApiTokenServiceProvider::class);

        $this->expectException(InvalidDefaultDecoderException::class);
        $this->expectExceptionMessage('No default decoder set');

        $app->get(DecoderInterface::class);
    }
}
