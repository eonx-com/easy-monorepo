<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\Laravel;

use EonX\EasyEncryption\AwsCloudHsm\Configurator\AwsCloudHsmSdkConfigurator;
use EonX\EasyEncryption\AwsCloudHsm\Encryptor\AwsCloudHsmEncryptorInterface;
use EonX\EasyEncryption\AwsCloudHsm\Exception\AwsCloudHsmInvalidConfigurationException;
use EonX\EasyEncryption\Common\Encryptor\EncryptorInterface;
use EonX\EasyEncryption\Encryptable\HashCalculator\HashCalculatorInterface;
use EonX\EasyEncryption\Encryptable\HashCalculator\HmacSha512HashCalculator;
use EonX\EasyEncryption\Encryptable\Hasher\EncryptableFieldHasherInterface;
use EonX\EasyEncryption\Tests\Stub\Encryptor\AwsCloudHsmEncryptorStub;
use EonX\EasyEncryption\Tests\Stub\Entity\EncryptableEntityStub;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class EasyEncryptionServiceProviderTest extends AbstractLaravelTestCase
{
    use PrivatePropertyAccessTrait;

    /**
     * @see testAwsCloudHsmSdkConfiguratorUsesClusterTypeAndServerPort
     */
    public static function provideClusterTypeAndServerPortData(): iterable
    {
        yield 'Package config' => [
            'hsmConfig' => [],
            'expectedClusterType' => 'hsm1',
            'expectedServerPort' => 2223,
        ];

        yield 'hsm2m cluster and custom port' => [
            'hsmConfig' => [
                'cluster_type' => 'hsm2m',
                'server_port' => 2225,
            ],
            'expectedClusterType' => 'hsm2m',
            'expectedServerPort' => 2225,
        ];

        yield 'Port as a string' => [
            'hsmConfig' => [
                'server_port' => '2225',
            ],
            'expectedClusterType' => 'hsm1',
            'expectedServerPort' => 2225,
        ];

        yield 'Published config with null values' => [
            'hsmConfig' => [
                'cluster_type' => null,
                'server_port' => null,
            ],
            'expectedClusterType' => 'hsm1',
            'expectedServerPort' => 2223,
        ];

        yield 'Empty env values' => [
            'hsmConfig' => [
                'cluster_type' => '',
                'server_port' => '',
            ],
            'expectedClusterType' => 'hsm1',
            'expectedServerPort' => 2223,
        ];
    }

    /**
     * @see testAwsCloudHsmSdkConfiguratorThrowsExceptionOnInvalidServerPort
     */
    public static function provideInvalidServerPortData(): iterable
    {
        yield 'Zero' => [
            'serverPort' => 0,
        ];

        yield 'Port with letters' => [
            'serverPort' => '2225abc',
        ];

        yield 'Float port' => [
            'serverPort' => '2225.9',
        ];
    }

    #[DataProvider('provideInvalidServerPortData')]
    public function testAwsCloudHsmSdkConfiguratorThrowsExceptionOnInvalidServerPort(int|string $serverPort): void
    {
        $config = require __DIR__ . '/../../../laravel/config/easy-encryption.php';
        $config['aws_cloud_hsm_encryptor'] = [
            ...$config['aws_cloud_hsm_encryptor'],
            'enabled' => true,
            'server_port' => $serverPort,
        ];
        $app = $this->getApplication([
            'easy-encryption' => $config,
        ]);

        $this->expectException(AwsCloudHsmInvalidConfigurationException::class);
        $this->expectExceptionMessage('The CloudHSM server port "0" is not supported.');

        $app->make(AwsCloudHsmSdkConfigurator::class);
    }

    #[DataProvider('provideClusterTypeAndServerPortData')]
    public function testAwsCloudHsmSdkConfiguratorUsesClusterTypeAndServerPort(
        array $hsmConfig,
        string $expectedClusterType,
        int $expectedServerPort,
    ): void {
        $config = require __DIR__ . '/../../../laravel/config/easy-encryption.php';
        $config['aws_cloud_hsm_encryptor'] = [
            ...$config['aws_cloud_hsm_encryptor'],
            ...$hsmConfig,
            'enabled' => true,
        ];
        $app = $this->getApplication([
            'easy-encryption' => $config,
        ]);

        $configurator = $app->make(AwsCloudHsmSdkConfigurator::class);

        self::assertSame($expectedClusterType, self::getPrivatePropertyValue($configurator, 'clusterType'));
        self::assertSame($expectedServerPort, self::getPrivatePropertyValue($configurator, 'serverPort'));
    }

    public function testItSucceedsWithDefaultHashNormalization(): void
    {
        $this->setAppKey('f42a3968db6a957300c4f0c46a341c80');
        $app = $this->getApplication([
            'easy-encryption.default_hash_normalizations' => ['lowercase'],
        ]);
        $hashCalculator = $app->make(HashCalculatorInterface::class);

        $fieldHasher = $app->make(EncryptableFieldHasherInterface::class);
        $hash = $fieldHasher->hashForField(EncryptableEntityStub::class, 'email', 'John.Doe@Example.com');

        self::assertInstanceOf(HmacSha512HashCalculator::class, $hashCalculator);
        self::assertSame($hashCalculator->calculate('john.doe@example.com'), $hash);
    }

    public function testItSucceedsWithDefaultHashNormalizationWithAwsCloudHsm(): void
    {
        $this->setAppKey('f42a3968db6a957300c4f0c46a341c80');
        $app = $this->getApplication([
            'easy-encryption.aws_cloud_hsm_encryptor.enabled' => true,
            'easy-encryption.default_hash_normalizations' => ['lowercase'],
        ]);
        $app->singleton(
            AwsCloudHsmEncryptorInterface::class,
            static fn(): AwsCloudHsmEncryptorInterface => new AwsCloudHsmEncryptorStub()
        );
        $hashCalculator = $app->make(HashCalculatorInterface::class);

        $fieldHasher = $app->make(EncryptableFieldHasherInterface::class);
        $hash = $fieldHasher->hashForField(EncryptableEntityStub::class, 'email', 'John.Doe@Example.com');

        self::assertSame($hashCalculator->calculate('john.doe@example.com'), $hash);
    }

    public function testItSucceedsWithFieldOverrideRegardlessOfGlobalDefault(): void
    {
        $this->setAppKey('f42a3968db6a957300c4f0c46a341c80');
        $app = $this->getApplication([
            'easy-encryption.aws_cloud_hsm_encryptor.enabled' => true,
            'easy-encryption.default_hash_normalizations' => ['lowercase'],
        ]);
        $app->singleton(
            AwsCloudHsmEncryptorInterface::class,
            static fn(): AwsCloudHsmEncryptorInterface => new AwsCloudHsmEncryptorStub()
        );
        $hashCalculator = $app->make(HashCalculatorInterface::class);

        $fieldHasher = $app->make(EncryptableFieldHasherInterface::class);
        $hash = $fieldHasher->hashForField(EncryptableEntityStub::class, 'caseSensitiveCode', 'AbC123');

        self::assertSame($hashCalculator->calculate('AbC123'), $hash);
    }

    public function testSanity(): void
    {
        $this->setAppKey('f42a3968db6a957300c4f0c46a341c80');

        $app = $this->getApplication();
        $encryptor = $app->get(EncryptorInterface::class);
        $message = 'my message to encrypt';

        self::assertInstanceOf(EncryptorInterface::class, $encryptor);
        self::assertEquals($message, $encryptor->decrypt($encryptor->encrypt($message)));
    }
}
