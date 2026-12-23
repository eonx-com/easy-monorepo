<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\AwsCloudHsm\Encryptor;

use EonX\EasyEncryption\AwsCloudHsm\Builder\AwsCloudHsmSdkOptionsBuilder;
use EonX\EasyEncryption\AwsCloudHsm\Configurator\AwsCloudHsmSdkConfigurator;
use EonX\EasyEncryption\AwsCloudHsm\Encryptor\AwsCloudHsmEncryptor;
use EonX\EasyEncryption\Common\Exception\CouldNotDecryptException;
use EonX\EasyEncryption\Common\Exception\CouldNotEncryptException;
use EonX\EasyEncryption\Common\Exception\InvalidEncryptionKeyException;
use EonX\EasyEncryption\Tests\Fixture\Sandbox\CloudHsmSandbox;
use EonX\EasyEncryption\Tests\Stub\Module\Pkcs11ModuleStub;
use EonX\EasyEncryption\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Pkcs11\Exception as Pkcs11Exception;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;
use Symfony\Component\ErrorHandler\BufferingLogger;
use UnexpectedValueException;

#[RequiresPhpExtension('pkcs11')]
#[RunTestsInSeparateProcesses]
final class AwsCloudHsmEncryptorTest extends AbstractUnitTestCase
{
    private CloudHsmSandbox $sandbox;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sandbox = new CloudHsmSandbox();
        $this->sandbox->loadConfigurator();

        Pkcs11ModuleStub::setKeys([
            'app' => 'some-key-of-exactly-32-bytes-len',
            'some-default-key' => 'another-key-of-exactly-32-bytes-',
        ]);
    }

    protected function tearDown(): void
    {
        $this->sandbox->remove();

        parent::tearDown();
    }

    /**
     * @see testEncryptRawThrowsOnInvalidKey
     */
    public static function provideInvalidKeyData(): iterable
    {
        yield 'empty string' => [
            'key' => '',
        ];

        yield 'array' => [
            'key' => [
                'key' => 'some-value',
            ],
        ];
    }

    public function testDecryptRawSucceedsAfterSessionIsLost(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $logger = new BufferingLogger();
        $sut = $this->createEncryptor(logger: $logger);
        $encrypted = $sut->encryptRaw('some-text');
        Pkcs11ModuleStub::getLastSession()
            ->lose();

        $result = $sut->decryptRaw($encrypted);

        self::assertSame('some-text', $result);
        self::assertSame(2, Pkcs11ModuleStub::getOpenedSessionsCount());
        self::assertSame(
            ['AWS CloudHSM operation failed', 'Resetting AWS CloudHSM PKCS11 session'],
            \array_column($logger->cleanLogs(), 1)
        );
    }

    public function testDecryptRawThrowsWithAnotherAad(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $encrypted = $this->createEncryptor(aad: 'some-aad')
            ->encryptRaw('some-text');
        $sut = $this->createEncryptor(aad: 'another-aad');

        $this->expectException(CouldNotDecryptException::class);
        $this->expectExceptionMessage('CKR_ENCRYPTED_DATA_INVALID');

        $sut->decryptRaw($encrypted);
    }

    public function testEncryptFailsAfterThreeAttempts(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $logger = new BufferingLogger();
        $sut = $this->createEncryptor(logger: $logger);
        $sut->init();
        $session = Pkcs11ModuleStub::getLastSession();
        $session->failNextOperation(new RuntimeException('some-failure-1'));
        $session->failNextOperation(new RuntimeException('some-failure-2'));
        $lastFailure = new RuntimeException('some-failure-3', 3);
        $session->failNextOperation($lastFailure);
        $exception = null;

        try {
            $sut->encrypt('some-text');
        } catch (CouldNotEncryptException $exception) {
        }

        self::assertSame('some-failure-3', $exception?->getMessage());
        self::assertSame(3, $exception->getCode());
        self::assertSame($lastFailure, $exception->getPrevious());
        self::assertSame(
            [
                [
                    'warning',
                    'AWS CloudHSM operation failed',
                    [
                        'exception_class' => RuntimeException::class,
                        'exception_message' => 'some-failure-1',
                        'shouldRetry' => true,
                    ],
                ],
                [
                    'warning',
                    'AWS CloudHSM operation failed',
                    [
                        'exception_class' => RuntimeException::class,
                        'exception_message' => 'some-failure-2',
                        'shouldRetry' => true,
                    ],
                ],
                [
                    'warning',
                    'AWS CloudHSM operation failed',
                    [
                        'exception_class' => RuntimeException::class,
                        'exception_message' => 'some-failure-3',
                        'shouldRetry' => false,
                    ],
                ],
            ],
            $logger->cleanLogs()
        );
        self::assertSame(1, Pkcs11ModuleStub::getOpenedSessionsCount());
    }

    #[DataProvider('provideInvalidKeyData')]
    public function testEncryptRawThrowsOnInvalidKey(array|string $key): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $sut = $this->createEncryptor();

        $this->expectException(InvalidEncryptionKeyException::class);
        $this->expectExceptionMessage('Encryption key must be either null or non-empty string for');

        $sut->encryptRaw('some-text', $key);
    }

    public function testEncryptSucceeds(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $sut = $this->createEncryptor(aad: 'some-aad', defaultKeyName: 'some-default-key');

        $encrypted = $sut->encrypt('some-text');
        $encryptedWithAnotherKey = $sut->encrypt('another-text', 'app');

        $decrypted = $sut->decrypt($encrypted);
        $decryptedWithAnotherKey = $sut->decrypt($encryptedWithAnotherKey);
        self::assertSame('some-text', $decrypted->getRawDecryptedString());
        self::assertSame('some-default-key', $decrypted->getKeyName());
        self::assertSame('another-text', $decryptedWithAnotherKey->getRawDecryptedString());
        self::assertSame('app', $decryptedWithAnotherKey->getKeyName());
    }

    public function testEncryptSucceedsAfterTemporaryFailure(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $sut = $this->createEncryptor();
        $sut->init();
        Pkcs11ModuleStub::getLastSession()
            ->failNextOperation(new RuntimeException('some-failure'));

        $encrypted = $sut->encryptRaw('some-text');

        self::assertSame('some-text', $sut->decryptRaw($encrypted));
        self::assertSame(1, Pkcs11ModuleStub::getOpenedSessionsCount());
    }

    public function testEncryptThrowsOriginalExceptionWhenSessionCannotBeReopened(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $logger = new BufferingLogger();
        $sut = $this->createEncryptor(logger: $logger);
        $sut->init();
        Pkcs11ModuleStub::getLastSession()
            ->lose();
        Pkcs11ModuleStub::makeUnavailable();
        $exception = null;

        try {
            $sut->encrypt('some-text');
        } catch (CouldNotEncryptException $exception) {
        }

        self::assertSame('(0x00000006/CKR_FUNCTION_FAILED) PKCS#11 module error', $exception?->getMessage());
        $logs = $logger->cleanLogs();
        self::assertCount(3, $logs);
        self::assertSame(
            [
                'error',
                'Failed to reinitialize AWS CloudHSM session',
                [
                    'exception_class' => Pkcs11Exception::class,
                    'exception_message' => 'Unable to initialise PKCS11 module: ' . Pkcs11ModuleStub::LIBRARY_PATH,
                ],
            ],
            $logs[2]
        );
    }

    public function testEncryptThrowsWhenKeyIsNotFound(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $sut = $this->createEncryptor();

        $this->expectException(InvalidEncryptionKeyException::class);
        $this->expectExceptionMessage('No key handle found for label "some-missing-key"');

        $sut->encrypt('some-text', 'some-missing-key');
    }

    public function testEncryptThrowsWhenPkcs11LibraryIsNotInstalled(): void
    {
        $this->sandbox->loadEncryptor();
        $sut = $this->createEncryptor();

        $this->expectException(CouldNotEncryptException::class);
        $this->expectExceptionMessageMatches(\sprintf(
            '#^Unable to initialise PKCS11 module: .*%s/lib/libcloudhsm_pkcs11\.so#',
            \preg_quote($this->sandbox->getDirectory(), '#')
        ));

        $sut->encrypt('some-text');
    }

    public function testInitSucceedsOnce(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $sut = $this->createEncryptor();

        $sut->init();
        $sut->init();
        $sut->encrypt('some-text');
        $sut->encrypt('some-text');

        self::assertSame(1, Pkcs11ModuleStub::getOpenedSessionsCount());
        self::assertSame(1, Pkcs11ModuleStub::getLastSession()->getSearchesCount());
        self::assertSame('hsm1', $this->sandbox->getSdkConfig()['clusters'][0]['type']);
    }

    public function testInitThrowsWhenSlotListIsEmpty(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        Pkcs11ModuleStub::removeSlots();
        $sut = $this->createEncryptor();

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Slot list is empty');

        $sut->init();
    }

    public function testInitThrowsWhenUserPinIsWrong(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        Pkcs11ModuleStub::setUserPin('another-user:another-pin');
        $sut = $this->createEncryptor();

        $this->expectException(Pkcs11Exception::class);
        $this->expectExceptionMessage('CKR_PIN_INCORRECT');

        $sut->init();
    }

    public function testResetSucceeds(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $sut = $this->createEncryptor();
        $encrypted = $sut->encryptRaw('some-text');
        Pkcs11ModuleStub::getLastSession()
            ->lose();
        $this->sandbox->removeSdkConfig();

        $sut->reset();

        self::assertSame('some-text', $sut->decryptRaw($encrypted));
        self::assertSame(2, Pkcs11ModuleStub::getOpenedSessionsCount());
        self::assertFalse($this->sandbox->hasSdkConfig());
    }

    public function testResetSucceedsWithoutSession(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $sut = $this->createEncryptor();

        $sut->reset();

        self::assertSame(0, Pkcs11ModuleStub::getOpenedSessionsCount());
    }

    public function testSignSucceeds(): void
    {
        $this->sandbox->loadEncryptorWithPkcs11Stubs();
        $sut = $this->createEncryptor();

        $signature = $sut->sign('some-text');
        $signatureWithAnotherKey = $sut->sign('some-text', 'some-default-key');

        self::assertSame('a2dba6c5f04fd5e4c54ae4f6271ec188033534e95fb573f181080aa728a3f5f9'
            . '355d2acaf5ce78dbc8f4fcf4783b7e6761c7a85255634544667d72a8bf3ecaae', $signature);
        self::assertSame('e75364f2d7e28ba221bd9c2c565a9e27380aba5349db94491813ec94a6351593'
            . '9e3962088c54c8f4ae0adc2c2fb20bb22db844c188753762af48189f29725848', $signatureWithAnotherKey);
    }

    private function createEncryptor(
        string $aad = '',
        ?string $defaultKeyName = null,
        LoggerInterface $logger = new NullLogger(),
    ): AwsCloudHsmEncryptor {
        return new AwsCloudHsmEncryptor(
            'some-user:some-pin',
            new AwsCloudHsmSdkConfigurator(
                new AwsCloudHsmSdkOptionsBuilder($this->sandbox->getCaCertFile(), ipAddress: '10.0.0.1'),
                useConfigureTool: false
            ),
            $aad,
            $defaultKeyName,
            $logger
        );
    }
}
