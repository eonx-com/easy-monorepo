<?php
declare(strict_types=1);

namespace EonX\EasyRandom\Tests\Unit\Laravel;

use EonX\EasyRandom\Generator\RandomGenerator;
use EonX\EasyRandom\Generator\RandomGeneratorInterface;
use EonX\EasyRandom\Generator\RandomIntegerGenerator;
use EonX\EasyRandom\Generator\RandomIntegerGeneratorInterface;
use EonX\EasyRandom\Generator\RandomStringGenerator;
use EonX\EasyRandom\Generator\RandomStringGeneratorInterface;
use EonX\EasyRandom\Generator\UuidGenerator;
use EonX\EasyRandom\Generator\UuidGeneratorInterface;
use EonX\EasyRandom\Laravel\EasyRandomServiceProvider;
use Illuminate\Support\ServiceProvider;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV1;
use Symfony\Component\Uid\UuidV4;
use Symfony\Component\Uid\UuidV6;
use Symfony\Component\Uid\UuidV7;

final class EasyRandomServiceProviderTest extends AbstractLaravelTestCase
{
    /**
     * @see testUuidGeneratorInstance
     */
    public static function provideConfigsForUuidGenerator(): iterable
    {
        yield 'UUID v1' => [
            'config' => [
                'easy-random' => [
                    'uuid_version' => 1,
                ],
            ],
            'expectedUuidClass' => UuidV1::class,
        ];

        yield 'UUID v4' => [
            'config' => [
                'easy-random' => [
                    'uuid_version' => 4,
                ],
            ],
            'expectedUuidClass' => UuidV4::class,
        ];

        yield 'UUID v4 as a string' => [
            'config' => [
                'easy-random' => [
                    'uuid_version' => '4',
                ],
            ],
            'expectedUuidClass' => UuidV4::class,
        ];

        yield 'UUID v6' => [
            'config' => [
                'easy-random' => [
                    'uuid_version' => 6,
                ],
            ],
            'expectedUuidClass' => UuidV6::class,
        ];

        yield 'UUID v7' => [
            'config' => [
                'easy-random' => [
                    'uuid_version' => 7,
                ],
            ],
            'expectedUuidClass' => UuidV7::class,
        ];
    }

    public function testItPublishesTheConfigFile(): void
    {
        $app = $this->getApp();

        $app->boot();
        $publishedPaths = ServiceProvider::pathsToPublish(EasyRandomServiceProvider::class);

        self::assertSame(
            [
                \dirname(__DIR__, 3) . '/laravel/config/easy-random.php' => $app->basePath('config/easy-random.php'),
            ],
            $publishedPaths
        );
    }

    public function testItUsesUuidV6ByDefault(): void
    {
        $sut = $this->getApp();

        $result = $sut->get(RandomGeneratorInterface::class)
            ->uuid();

        self::assertSame(6, \config('easy-random.uuid_version'));
        self::assertInstanceOf(UuidV6::class, Uuid::fromString($result));
    }

    public function testRandomGeneratorInstance(): void
    {
        $sut = $this->getApp();

        $result = $sut->get(RandomGeneratorInterface::class);

        self::assertInstanceOf(RandomGenerator::class, $result);
        self::assertInstanceOf(
            RandomStringGenerator::class,
            self::getPrivatePropertyValue($result, 'randomStringGenerator')
        );
        self::assertInstanceOf(
            RandomIntegerGenerator::class,
            self::getPrivatePropertyValue($result, 'randomIntegerGenerator')
        );
        self::assertInstanceOf(UuidGenerator::class, self::getPrivatePropertyValue($result, 'uuidGenerator'));
    }

    public function testRandomGeneratorUsesSharedGenerators(): void
    {
        $sut = $this->getApp();

        $result = $sut->get(RandomGeneratorInterface::class);

        self::assertSame($result, $sut->get(RandomGeneratorInterface::class));
        self::assertSame(
            $sut->get(RandomStringGeneratorInterface::class),
            self::getPrivatePropertyValue($result, 'randomStringGenerator')
        );
        self::assertSame(
            $sut->get(RandomIntegerGeneratorInterface::class),
            self::getPrivatePropertyValue($result, 'randomIntegerGenerator')
        );
        self::assertSame(
            $sut->get(UuidGeneratorInterface::class),
            self::getPrivatePropertyValue($result, 'uuidGenerator')
        );
    }

    public function testRandomIntegerGeneratorInstance(): void
    {
        $sut = $this->getApp();

        $result = $sut->get(RandomIntegerGeneratorInterface::class);

        self::assertInstanceOf(RandomIntegerGenerator::class, $result);
    }

    public function testRandomStringGeneratorInstance(): void
    {
        $sut = $this->getApp();

        $result = $sut->get(RandomStringGeneratorInterface::class);

        self::assertInstanceOf(RandomStringGenerator::class, $result);
    }

    public function testUnsupportedUuidVersionThrowsLogicException(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Unsupported UUID version "3". Supported versions are: 1, 4, 6, 7');

        $this->getApp([
            'easy-random' => [
                'uuid_version' => 3,
            ],
        ]);
    }

    /**
     * @param string[] $config
     * @param class-string $expectedUuidClass
     */
    #[DataProvider('provideConfigsForUuidGenerator')]
    public function testUuidGeneratorInstance(array $config, string $expectedUuidClass): void
    {
        $sut = $this->getApp($config);

        $result = $sut->get(UuidGeneratorInterface::class);

        /** @var object $uuidFactory */
        $uuidFactory = self::getPrivatePropertyValue($result, 'uuidFactory');
        self::assertSame($expectedUuidClass, self::getPrivatePropertyValue($uuidFactory, 'defaultClass'));
    }
}
