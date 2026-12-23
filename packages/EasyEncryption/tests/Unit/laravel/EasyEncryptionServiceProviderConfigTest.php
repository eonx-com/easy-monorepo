<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\Laravel;

use EonX\EasyEncryption\AwsCloudHsm\Encryptor\AwsCloudHsmEncryptorInterface;
use EonX\EasyEncryption\Common\Encryptor\EncryptorInterface;
use EonX\EasyEncryption\Common\Exception\InvalidEncryptionKeyException;
use EonX\EasyEncryption\Encryptable\Encryptor\StringEncryptorInterface;
use EonX\EasyEncryption\Encryptable\HashCalculator\HashCalculatorInterface;
use EonX\EasyEncryption\Encryptable\Hasher\EncryptableFieldHasherInterface;
use EonX\EasyEncryption\Laravel\EasyEncryptionServiceProvider;
use EonX\EasyEncryption\Tests\Fixture\Sandbox\CloudHsmSandbox;
use EonX\EasyEncryption\Tests\Fixture\Server\AwsServer;
use EonX\EasyEncryption\Tests\Stub\Entity\EncryptableEntityStub;
use EonX\EasyEncryption\Tests\Stub\Module\Pkcs11ModuleStub;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Psr\Log\NullLogger;
use RuntimeException;
use Symfony\Component\ErrorHandler\BufferingLogger;

final class EasyEncryptionServiceProviderConfigTest extends AbstractLaravelTestCase
{
    private ?AwsServer $awsServer = null;

    private ?CloudHsmSandbox $sandbox = null;

    protected function tearDown(): void
    {
        $this->awsServer?->stop();
        $this->sandbox?->remove();

        parent::tearDown();
    }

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
        $config = require __DIR__ . '/../../../laravel/config/easy-encryption.php';
        $app = $this->getApplication([
            'easy-encryption.aws_cloud_hsm_encryptor' => [
                ...$config['aws_cloud_hsm_encryptor'],
                'ca_cert_file' => $sandbox->getCaCertFile(),
                'cluster_id' => 'cluster-abcdefghijk',
                'enabled' => true,
                'region' => 'us-east-1',
                'role_arn' => 'arn:aws:iam::123456789012:role/some-role',
                'use_aws_cloud_hsm_configure_tool' => false,
                'user_pin' => 'some-user:some-pin',
            ],
        ]);
        $app->instance('log', new NullLogger());

        $app->make(AwsCloudHsmEncryptorInterface::class)->encrypt('some-text');

        \parse_str($this->awsServer->getRequest('sts')['body'], $stsParameters);
        self::assertSame('arn:aws:iam::123456789012:role/some-role', $stsParameters['RoleArn']);
        self::assertStringContainsString(
            '/us-east-1/cloudhsm/',
            $this->awsServer->getRequest('cloudhsm')['authorization']
        );
        self::assertSame('cluster-abcdefghijk', $sandbox->getSdkConfig()['clusters'][0]['cluster']['cluster_id']);
    }

    #[RequiresPhpExtension('pkcs11')]
    #[RunInSeparateProcess]
    public function testAwsCloudHsmConfigSucceeds(): void
    {
        $sandbox = $this->createCloudHsmSandbox();
        Pkcs11ModuleStub::setKeys([
            'some-key' => 'some-key-of-exactly-32-bytes-len',
        ]);
        $app = $this->getApplication([
            'easy-encryption.aws_cloud_hsm_encryptor' => [
                'aad' => 'some-aad',
                'ca_cert_file' => $sandbox->getCaCertFile(),
                'cluster_id' => '',
                'disable_key_availability_check' => true,
                'enabled' => true,
                'ip_address' => '10.0.0.1',
                'region' => 'us-east-1',
                'role_arn' => null,
                'sdk_options' => [
                    '--log-level' => 'warn',
                ],
                'server_client_cert_file' => $sandbox->getClientCertFile(),
                'server_client_key_file' => $sandbox->getClientKeyFile(),
                'sign_key_name' => 'some-key',
                'use_aws_cloud_hsm_configure_tool' => false,
                'user_pin' => 'some-user:some-pin',
            ],
            'easy-encryption.default_key_name' => 'some-key',
            'easy-encryption.max_chunk_size' => 5,
        ]);
        $app->instance('log', new NullLogger());

        $encryptedString = $app->make(StringEncryptorInterface::class)->encrypt('some-text');
        $decryptedString = $app->make(StringEncryptorInterface::class)->decrypt($encryptedString->value);
        $encryptor = $app->make(AwsCloudHsmEncryptorInterface::class);
        $decrypted = $encryptor->decrypt($encryptor->encrypt('some-text'));
        $rawEncrypted = $encryptor->encryptRaw('some-text');
        $hash = $app->make(HashCalculatorInterface::class)->calculate('some-text');

        self::assertSame('some-text', $decryptedString);
        self::assertSame('some-key', $encryptedString->encryptionKeyName);
        self::assertCount(2, \explode(',', $encryptedString->value));
        self::assertSame('some-key', $decrypted->getKeyName());
        self::assertSame('some-text', Pkcs11ModuleStub::decrypt('some-key', 'some-aad', $rawEncrypted));
        self::assertSame(
            'a2dba6c5f04fd5e4c54ae4f6271ec188033534e95fb573f181080aa728a3f5f9'
            . '355d2acaf5ce78dbc8f4fcf4783b7e6761c7a85255634544667d72a8bf3ecaae',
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
                                    'port' => 2223,
                                ],
                            ],
                        ],
                        'type' => 'hsm1',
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

    #[RequiresPhpExtension('pkcs11')]
    #[RunInSeparateProcess]
    public function testAwsCloudHsmEncryptorUsesLogger(): void
    {
        $sandbox = $this->createCloudHsmSandbox();
        Pkcs11ModuleStub::setKeys([
            'app' => 'some-key-of-exactly-32-bytes-len',
        ]);
        $config = require __DIR__ . '/../../../laravel/config/easy-encryption.php';
        $app = $this->getApplication([
            'easy-encryption.aws_cloud_hsm_encryptor' => [
                ...$config['aws_cloud_hsm_encryptor'],
                'ca_cert_file' => $sandbox->getCaCertFile(),
                'enabled' => true,
                'ip_address' => '10.0.0.1',
                'use_aws_cloud_hsm_configure_tool' => false,
                'user_pin' => 'some-user:some-pin',
            ],
        ]);
        $logger = new BufferingLogger();
        $app->instance('log', $logger);
        $encryptor = $app->make(AwsCloudHsmEncryptorInterface::class);
        $encryptor->init();
        Pkcs11ModuleStub::getLastSession()
            ->failNextOperation(new RuntimeException('some-failure'));

        $encryptor->encrypt('some-text');

        self::assertSame(['AWS CloudHSM operation failed'], \array_column($logger->cleanLogs(), 1));
    }

    public function testConfigIsPublished(): void
    {
        $app = $this->getApplication();

        $app->boot();

        self::assertSame(
            [
                \realpath(__DIR__ . '/../../../laravel') . '/config/easy-encryption.php'
                    => $app->basePath('config/easy-encryption.php'),
            ],
            ServiceProvider::pathsToPublish(EasyEncryptionServiceProvider::class)
        );
    }

    public function testCustomConfigSucceeds(): void
    {
        $app = $this->getApplication([
            'easy-encryption' => [
                'default_encryption_key' => 'some-key-that-needs-a-salt',
                'default_hash_normalizations' => ['trim'],
                'default_key_name' => 'some-key-name',
                'default_salt' => 'some-16-byte-slt',
                'max_chunk_size' => 5,
            ],
        ]);
        $encryptor = $app->make(EncryptorInterface::class);

        $decrypted = $encryptor->decrypt($encryptor->encrypt('some-text'));
        $encryptedString = $app->make(StringEncryptorInterface::class)->encrypt('some-text');
        $hash = $app->make(EncryptableFieldHasherInterface::class)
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
        $this->setAppKey('f42a3968db6a957300c4f0c46a341c80');
        $app = $this->getApplication();
        $encryptor = $app->make(EncryptorInterface::class);
        $stringEncryptor = $app->make(StringEncryptorInterface::class);

        $decrypted = $encryptor->decrypt($encryptor->encrypt('some-text'));
        $encryptedString = $stringEncryptor->encrypt(\str_repeat('a', 16224));
        $encryptedLongString = $stringEncryptor->encrypt(\str_repeat('a', 16225));
        $hash = $app->make(EncryptableFieldHasherInterface::class)
            ->hashForField(EncryptableEntityStub::class, 'email', 'John.Doe@Example.com');

        self::assertSame('some-text', $decrypted->getRawDecryptedString());
        self::assertSame('app', $decrypted->getKeyName());
        self::assertStringStartsNotWith('chunked:', $encryptedString->value);
        self::assertStringStartsWith('chunked:', $encryptedLongString->value);
        self::assertSame(
            '5bd17612bdd44f5e0c8edd854dffca902710fc39d30092aebf45ddd39a8ce24f'
            . '5c7d2d0dac3d428ce17322ed20f28083763b246792d571fdd3823e55d11ad78f',
            $hash
        );
    }

    #[WithEnvironmentVariable('APP_KEY', 'some-key-that-needs-a-salt')]
    #[WithEnvironmentVariable('APP_SALT', 'some-16-byte-slt')]
    public function testDefaultConfigSucceedsWithSalt(): void
    {
        $encryptor = $this->getApplication()
            ->make(EncryptorInterface::class);

        $decrypted = $encryptor->decrypt($encryptor->encrypt('some-text'));

        self::assertSame('some-text', $decrypted->getRawDecryptedString());
    }

    public function testEncryptThrowsWithoutDefaultKeyResolvers(): void
    {
        $app = $this->getApplication([
            'easy-encryption.use_default_key_resolvers' => false,
        ]);
        $encryptor = $app->make(EncryptorInterface::class);

        $this->expectException(InvalidEncryptionKeyException::class);
        $this->expectExceptionMessage('Key must be created from its name');

        $encryptor->encrypt('some-text');
    }

    private function createCloudHsmSandbox(): CloudHsmSandbox
    {
        $this->sandbox = new CloudHsmSandbox();
        $this->sandbox->loadConfigurator();
        $this->sandbox->loadEncryptorWithPkcs11Stubs();

        return $this->sandbox;
    }
}
