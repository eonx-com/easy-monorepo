<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\Bundle;

use EonX\EasyEncryption\AwsCloudHsm\Encryptor\AwsCloudHsmEncryptorInterface;
use EonX\EasyEncryption\Bundle\EasyEncryptionBundle;
use EonX\EasyEncryption\Common\Encryptor\EncryptorInterface;
use EonX\EasyEncryption\Common\Exception\InvalidEncryptionKeyException;
use EonX\EasyEncryption\Encryptable\Encryptor\StringEncryptorInterface;
use EonX\EasyEncryption\Encryptable\HashCalculator\HashCalculatorInterface;
use EonX\EasyEncryption\Encryptable\Hasher\EncryptableFieldHasherInterface;
use EonX\EasyEncryption\Encryptable\Listener\DoctrineEncryptionListener;
use EonX\EasyEncryption\Encryptable\Serializer\EncryptableAwareMessengerSerializer;
use EonX\EasyEncryption\Tests\Fixture\Autoloader\HidingAutoloader;
use EonX\EasyEncryption\Tests\Fixture\Sandbox\CloudHsmSandbox;
use EonX\EasyEncryption\Tests\Fixture\Server\AwsServer;
use EonX\EasyEncryption\Tests\Stub\Entity\EncryptableEntityStub;
use EonX\EasyEncryption\Tests\Stub\Module\Pkcs11ModuleStub;
use EonX\EasyEncryption\Tests\Unit\AbstractSymfonyTestCase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

final class EasyEncryptionBundleTest extends AbstractSymfonyTestCase
{
    private ?AwsServer $awsServer = null;

    private ?CloudHsmSandbox $sandbox = null;

    protected function tearDown(): void
    {
        $this->awsServer?->stop();
        $this->sandbox?->remove();

        parent::tearDown();
    }

    /**
     * @see packages/EasyEncryption/tests/Fixture/app/config/packages/aws_cloud_hsm_cluster
     */
    #[RequiresPhpExtension('pkcs11')]
    #[RunInSeparateProcess]
    public function testAwsCloudHsmClusterConfigSucceeds(): void
    {
        $sandbox = $this->createCloudHsmSandbox();
        $this->awsServer = new AwsServer($sandbox->getDirectory());
        $this->awsServer->start();
        $this->awsServer->respondWithAssumedRole();
        $this->awsServer->respond('cloudhsm', 200, '{"Clusters": [{"Hsms": [{"EniIp": "10.0.0.1"}]}]}');
        Pkcs11ModuleStub::setKeys([
            'app' => 'some-key-of-exactly-32-bytes-len',
        ]);
        self::bootKernel(['environment' => 'aws_cloud_hsm_cluster']);

        self::getService(EncryptorInterface::class)->encrypt('some-text');

        \parse_str($this->awsServer->getRequest('sts')['body'], $stsParameters);
        self::assertSame('arn:aws:iam::123456789012:role/some-role', $stsParameters['RoleArn']);
        self::assertStringContainsString(
            '/us-east-1/cloudhsm/',
            $this->awsServer->getRequest('cloudhsm')['authorization']
        );
        self::assertSame(
            [
                'cluster' => [
                    'hsm_ca_file' => $sandbox->getCaCertFile(),
                    'options' => [
                        'disable_key_availability_check' => false,
                    ],
                    'cluster_id' => 'cluster-abcdefghijk',
                    'servers' => [
                        [
                            'enable' => true,
                            'hostname' => '10.0.0.1',
                            'port' => 2223,
                        ],
                    ],
                ],
                'type' => 'hsm1',
            ],
            $sandbox->getSdkConfig()['clusters'][0]
        );
    }

    /**
     * @see packages/EasyEncryption/tests/Fixture/app/config/packages/aws_cloud_hsm
     */
    #[RequiresPhpExtension('pkcs11')]
    #[RunInSeparateProcess]
    public function testAwsCloudHsmConfigSucceeds(): void
    {
        $sandbox = $this->createCloudHsmSandbox();
        Pkcs11ModuleStub::setKeys([
            'some-key' => 'some-key-of-exactly-32-bytes-len',
            'some-sign-key' => 'another-key-of-exactly-32-bytes-',
        ]);
        self::bootKernel(['environment' => 'aws_cloud_hsm']);
        $encryptor = self::getService(EncryptorInterface::class);

        $decrypted = $encryptor->decrypt($encryptor->encrypt('some-text'));
        $rawEncrypted = $encryptor->encryptRaw('some-text');
        $hash = self::getService(HashCalculatorInterface::class)->calculate('some-text');

        self::assertSame('some-text', $decrypted->getRawDecryptedString());
        self::assertSame('some-key', $decrypted->getKeyName());
        self::assertSame('some-text', Pkcs11ModuleStub::decrypt('some-key', 'some-aad', $rawEncrypted));
        self::assertSame(
            'e75364f2d7e28ba221bd9c2c565a9e27380aba5349db94491813ec94a6351593'
            . '9e3962088c54c8f4ae0adc2c2fb20bb22db844c188753762af48189f29725848',
            $hash
        );
        self::assertSame(
            [
                'clusters' => [
                    [
                        'cluster' => [
                            'hsm_ca_file' => $sandbox->getCaCertFile(),
                            'options' => [
                                'disable_key_availability_check' => true,
                            ],
                            'client_cert_path' => $sandbox->getClientCertFile(),
                            'client_key_path' => $sandbox->getClientKeyFile(),
                            'servers' => [
                                [
                                    'enable' => true,
                                    'hostname' => '10.0.0.1',
                                    'port' => 2225,
                                ],
                            ],
                        ],
                        'type' => 'hsm2m',
                    ],
                ],
                'logging' => [
                    'log_file' => $sandbox->getDirectory() . '/run/cloudhsm-pkcs11.log',
                    'log_interval' => 'daily',
                    'log_level' => 'warn',
                    'log_type' => 'file',
                ],
            ],
            $sandbox->getSdkConfig()
        );
    }

    /**
     * @see packages/EasyEncryption/tests/Fixture/app/config/packages/aws_cloud_hsm_defaults
     */
    #[RequiresPhpExtension('pkcs11')]
    #[RunInSeparateProcess]
    public function testAwsCloudHsmDefaultConfigSucceeds(): void
    {
        $sandbox = $this->createCloudHsmSandbox();
        $argumentsFile = $sandbox->getDirectory() . '/arguments';
        $sandbox->installConfigureTool(\sprintf('printf "%%s\n" "$@" > %s', $argumentsFile));
        Pkcs11ModuleStub::setKeys([
            'app' => 'some-key-of-exactly-32-bytes-len',
            'app-sign' => 'another-key-of-exactly-32-bytes-',
        ]);
        self::bootKernel(['environment' => 'aws_cloud_hsm_defaults']);
        $encryptor = self::getService(EncryptorInterface::class);

        $decrypted = $encryptor->decrypt($encryptor->encrypt('some-text'));
        $rawEncrypted = $encryptor->encryptRaw('some-text');
        $hash = self::getService(HashCalculatorInterface::class)->calculate('some-text');

        self::assertSame('app', $decrypted->getKeyName());
        self::assertSame('some-text', Pkcs11ModuleStub::decrypt('app', '', $rawEncrypted));
        self::assertSame(
            'e75364f2d7e28ba221bd9c2c565a9e27380aba5349db94491813ec94a6351593'
            . '9e3962088c54c8f4ae0adc2c2fb20bb22db844c188753762af48189f29725848',
            $hash
        );
        self::assertSame(
            ['-a', '10.0.0.1', '--hsm-ca-cert', $sandbox->getCaCertFile(), '--region', 'ap-southeast-2'],
            \file($argumentsFile, \FILE_IGNORE_NEW_LINES)
        );
    }

    public function testAwsCloudHsmEncryptorUsesLogChannel(): void
    {
        $container = $this->loadExtension([
            'aws_cloud_hsm_encryptor' => [
                'enabled' => true,
            ],
        ]);

        self::assertSame(
            [
                [
                    'channel' => 'easy_encryption',
                ],
            ],
            $container->getDefinition(AwsCloudHsmEncryptorInterface::class)->getTag('monolog.logger')
        );
    }

    /**
     * @see packages/EasyEncryption/tests/Fixture/app/config/packages/custom_config
     */
    public function testCustomConfigSucceeds(): void
    {
        self::bootKernel(['environment' => 'custom_config']);
        $encryptor = self::getService(EncryptorInterface::class);

        $decrypted = $encryptor->decrypt($encryptor->encrypt('some-text'));
        $encryptedString = self::getService(StringEncryptorInterface::class)->encrypt('some-text');
        $hash = self::getService(EncryptableFieldHasherInterface::class)
            ->hashForField(EncryptableEntityStub::class, 'email', ' John@Example.com ');

        self::assertSame('some-text', $decrypted->getRawDecryptedString());
        self::assertSame('some-key-name', $decrypted->getKeyName());
        self::assertSame('some-key-name', $encryptedString->encryptionKeyName);
        self::assertCount(2, \explode(',', $encryptedString->value));
        self::assertSame(
            '4f48c4e807444c393f93f38e44a9914fba7082cf941cbeaab6c1e97f356ed83a'
            . '7e927da8b009a231a95fd9b4b635439a12b9242ffb42732d153fd87df841bc2b',
            $hash
        );
    }

    public function testDefaultConfigSucceeds(): void
    {
        self::bootKernel();
        $encryptor = self::getService(EncryptorInterface::class);

        $decrypted = $encryptor->decrypt($encryptor->encrypt('some-text'));
        $encryptedString = self::getService(StringEncryptorInterface::class)->encrypt(\str_repeat('a', 16224));
        $encryptedLongString = self::getService(StringEncryptorInterface::class)->encrypt(\str_repeat('a', 16225));

        self::assertSame('some-text', $decrypted->getRawDecryptedString());
        self::assertSame('app', $decrypted->getKeyName());
        self::assertStringStartsNotWith('chunked:', $encryptedString->value);
        self::assertStringStartsWith('chunked:', $encryptedLongString->value);
    }

    /**
     * @see packages/EasyEncryption/tests/Fixture/app/config/packages/custom_key_resolver
     */
    public function testEncryptSucceedsWithCustomKeyResolver(): void
    {
        self::bootKernel(['environment' => 'custom_key_resolver']);
        $encryptor = self::getService(EncryptorInterface::class);

        $decrypted = $encryptor->decrypt($encryptor->encrypt('some-text', 'some-custom-key'));

        self::assertSame('some-text', $decrypted->getRawDecryptedString());
    }

    /**
     * @see packages/EasyEncryption/tests/Fixture/app/config/packages/no_default_key_resolvers
     */
    public function testEncryptThrowsWithoutDefaultKeyResolvers(): void
    {
        self::bootKernel(['environment' => 'no_default_key_resolvers']);

        $this->expectException(InvalidEncryptionKeyException::class);
        $this->expectExceptionMessage('Key must be created from its name');

        self::getService(EncryptorInterface::class)->encrypt('some-text');
    }

    public function testInvalidHashNormalizationThrows(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('The value "some-normalization" is not allowed for path'
            . ' "easy_encryption.default_hash_normalizations.0"');

        $this->loadExtension([
            'default_hash_normalizations' => ['some-normalization'],
        ]);
    }

    public function testItSucceedsWithDefaultHashNormalization(): void
    {
        self::bootKernel();

        $hash = self::getService(EncryptableFieldHasherInterface::class)
            ->hashForField(EncryptableEntityStub::class, 'email', 'John.Doe@Example.com');

        self::assertSame(
            '5bd17612bdd44f5e0c8edd854dffca902710fc39d30092aebf45ddd39a8ce24f'
            . '5c7d2d0dac3d428ce17322ed20f28083763b246792d571fdd3823e55d11ad78f',
            $hash
        );
    }

    public function testItSucceedsWithFieldOverrideRegardlessOfGlobalDefault(): void
    {
        self::bootKernel();

        $hash = self::getService(EncryptableFieldHasherInterface::class)
            ->hashForField(EncryptableEntityStub::class, 'caseSensitiveCode', ' AbC123 ');

        self::assertSame(
            'b61c3c45a8782f200563b3ec2cbe591dad450d50399c29faf13eb82080a40c76'
            . 'c1c51e538ee88078723008ccbfd65d3e72fd6d802c0521c9cc926a72325a4382',
            $hash
        );
    }

    #[RunInSeparateProcess]
    public function testOptionalServicesAreNotRegisteredWithoutTheirPackages(): void
    {
        HidingAutoloader::hide('Doctrine\Bundle\\', 'Symfony\Component\Messenger\\');

        $container = $this->loadExtension();

        self::assertTrue($container->hasDefinition(EncryptorInterface::class));
        self::assertFalse($container->hasDefinition(DoctrineEncryptionListener::class));
        self::assertFalse($container->hasDefinition(EncryptableAwareMessengerSerializer::class));
    }

    private function createCloudHsmSandbox(): CloudHsmSandbox
    {
        $sandbox = new CloudHsmSandbox();
        $sandbox->loadConfigurator();
        $sandbox->loadEncryptorWithPkcs11Stubs();
        \putenv('TEST_CLOUD_HSM_DIR=' . $sandbox->getDirectory());
        $this->sandbox = $sandbox;

        return $sandbox;
    }

    private function loadExtension(array $config = []): ContainerBuilder
    {
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.build_dir' => __DIR__,
            'kernel.environment' => 'test',
        ]));
        new EasyEncryptionBundle()
            ->getContainerExtension()
            ?->load([$config], $container);

        return $container;
    }
}
