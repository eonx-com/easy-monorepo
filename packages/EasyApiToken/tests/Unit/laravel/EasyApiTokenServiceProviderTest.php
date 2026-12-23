<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\Laravel;

use EonX\EasyApiToken\Bundle\Enum\ConfigTag;
use EonX\EasyApiToken\Common\Decoder\BasicAuthDecoder;
use EonX\EasyApiToken\Common\Decoder\DecoderInterface;
use EonX\EasyApiToken\Common\Driver\HashedApiKeyDriverInterface;
use EonX\EasyApiToken\Common\Exception\InvalidDefaultDecoderException;
use EonX\EasyApiToken\Common\Factory\ApiTokenDecoderFactoryInterface;
use EonX\EasyApiToken\Laravel\EasyApiTokenServiceProvider;
use EonX\EasyApiToken\Tests\Stub\Provider\DecoderProviderStub;
use PHPUnit\Framework\Attributes\DataProvider;

final class EasyApiTokenServiceProviderTest extends AbstractLaravelTestCase
{
    /**
     * @see testRegisterSharesService
     */
    public static function provideSharedServices(): iterable
    {
        yield 'Decoder factory' => [ApiTokenDecoderFactoryInterface::class];

        yield 'Hashed API key driver' => [HashedApiKeyDriverInterface::class];
    }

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

    #[DataProvider('provideSharedServices')]
    public function testRegisterSharesService(string $service): void
    {
        $app = $this->getApplication();
        $app->register(EasyApiTokenServiceProvider::class);

        self::assertSame($app->get($service), $app->get($service));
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
