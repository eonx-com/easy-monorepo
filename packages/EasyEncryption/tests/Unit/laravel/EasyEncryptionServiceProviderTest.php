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
     * @see testAwsCloudHsmSdkUsesRegionAndRoleArn
     */
    public static function provideRegionAndRoleArnData(): iterable
    {
        yield 'Region and role ARN not set' => [
            'config' => [],
            'expectedRegion' => 'ap-southeast-2',
            'expectedRoleArn' => null,
        ];

        yield 'Empty region and role ARN' => [
            'config' => [
                'region' => '',
                'role_arn' => '',
            ],
            'expectedRegion' => 'ap-southeast-2',
            'expectedRoleArn' => null,
        ];

        yield 'Region and role ARN set' => [
            'config' => [
                'region' => 'us-east-1',
                'role_arn' => 'arn:aws:iam::123456789012:role/hsm',
            ],
            'expectedRegion' => 'us-east-1',
            'expectedRoleArn' => 'arn:aws:iam::123456789012:role/hsm',
        ];
    }

    /**
     * @see testAwsCloudHsmHashCalculatorUsesSignKeyName
     */
    public static function provideSignKeyNameData(): iterable
    {
        yield 'Sign key name not set' => [
            'signKeyName' => null,
            'expectedKeyName' => 'app',
        ];

        yield 'Empty sign key name' => [
            'signKeyName' => '',
            'expectedKeyName' => 'app',
        ];

        yield 'Sign key name set' => [
            'signKeyName' => 'app-sign',
            'expectedKeyName' => 'app-sign',
        ];
    }

    #[DataProvider('provideSignKeyNameData')]
    public function testAwsCloudHsmHashCalculatorUsesSignKeyName(?string $signKeyName, string $expectedKeyName): void
    {
        $app = $this->getApplication([
            'easy-encryption.aws_cloud_hsm_encryptor' => [
                'enabled' => true,
                'sign_key_name' => $signKeyName,
            ],
            'easy-encryption.default_key_name' => 'app',
        ]);
        $app->singleton(
            AwsCloudHsmEncryptorInterface::class,
            static fn(): AwsCloudHsmEncryptorInterface => new AwsCloudHsmEncryptorStub()
        );
        $hashCalculator = $app->make(HashCalculatorInterface::class);

        $hash = $hashCalculator->calculate('value');

        self::assertSame(\hash('sha256', $expectedKeyName . ':value'), $hash);
    }

    #[DataProvider('provideRegionAndRoleArnData')]
    public function testAwsCloudHsmSdkUsesRegionAndRoleArn(
        array $config,
        string $expectedRegion,
        ?string $expectedRoleArn,
    ): void {
        $app = $this->getApplication([
            'easy-encryption.aws_cloud_hsm_encryptor' => [
                'ca_cert_file' => __FILE__,
                'cluster_id' => 'cluster-id',
                'disable_key_availability_check' => false,
                'enabled' => true,
                ...$config,
            ],
        ]);
        $sdkOptionsBuilder = $app->make(AwsCloudHsmSdkOptionsBuilder::class);
        $sdkConfigurator = $app->make(AwsCloudHsmSdkConfigurator::class);

        $sdkOptions = $sdkOptionsBuilder->build();

        self::assertSame($expectedRegion, $sdkOptions['--region']);
        self::assertSame($expectedRoleArn, self::getPrivatePropertyValue($sdkConfigurator, 'roleArn'));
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
