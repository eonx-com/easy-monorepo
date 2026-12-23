<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\Laravel;

use EonX\EasyEncryption\AwsCloudHsm\Builder\AwsCloudHsmSdkOptionsBuilder;
use EonX\EasyEncryption\AwsCloudHsm\Configurator\AwsCloudHsmSdkConfigurator;
use EonX\EasyEncryption\AwsCloudHsm\Encryptor\AwsCloudHsmEncryptorInterface;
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
     * @see testAwsCloudHsmUsesConfig
     */
    public static function provideAwsCloudHsmConfigData(): iterable
    {
        yield 'Default config' => [
            'config' => [],
            'expectedSignKeyName' => 'app-sign',
            'expectedRegion' => 'ap-southeast-2',
            'expectedRoleArn' => null,
            'expectedUseConfigureTool' => true,
        ];

        yield 'Custom config' => [
            'config' => [
                'region' => 'us-east-1',
                'role_arn' => 'arn:aws:iam::123456789012:role/hsm',
                'sign_key_name' => 'custom-sign',
                'use_aws_cloud_hsm_configure_tool' => false,
            ],
            'expectedSignKeyName' => 'custom-sign',
            'expectedRegion' => 'us-east-1',
            'expectedRoleArn' => 'arn:aws:iam::123456789012:role/hsm',
            'expectedUseConfigureTool' => false,
        ];
    }

    #[DataProvider('provideAwsCloudHsmConfigData')]
    public function testAwsCloudHsmUsesConfig(
        array $config,
        string $expectedSignKeyName,
        string $expectedRegion,
        ?string $expectedRoleArn,
        bool $expectedUseConfigureTool,
    ): void {
        $packageConfig = require __DIR__ . '/../../../laravel/config/easy-encryption.php';
        $app = $this->getApplication([
            'easy-encryption.aws_cloud_hsm_encryptor' => [
                ...$packageConfig['aws_cloud_hsm_encryptor'],
                'ca_cert_file' => __FILE__,
                'cluster_id' => 'cluster-id',
                'enabled' => true,
                ...$config,
            ],
        ]);
        $app->singleton(
            AwsCloudHsmEncryptorInterface::class,
            static fn(): AwsCloudHsmEncryptorInterface => new AwsCloudHsmEncryptorStub()
        );
        $hashCalculator = $app->make(HashCalculatorInterface::class);
        $sdkOptionsBuilder = $app->make(AwsCloudHsmSdkOptionsBuilder::class);
        $sdkConfigurator = $app->make(AwsCloudHsmSdkConfigurator::class);

        $hash = $hashCalculator->calculate('value');
        $sdkOptions = $sdkOptionsBuilder->build();

        self::assertSame(\hash('sha256', $expectedSignKeyName . ':value'), $hash);
        self::assertSame($expectedRegion, $sdkOptions['--region']);
        self::assertSame($expectedRoleArn, self::getPrivatePropertyValue($sdkConfigurator, 'roleArn'));
        self::assertSame(
            $expectedUseConfigureTool,
            self::getPrivatePropertyValue($sdkConfigurator, 'useConfigureTool')
        );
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
            'easy-encryption.aws_cloud_hsm_encryptor.sign_key_name' => 'app-sign',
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
            'easy-encryption.aws_cloud_hsm_encryptor.sign_key_name' => 'app-sign',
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
