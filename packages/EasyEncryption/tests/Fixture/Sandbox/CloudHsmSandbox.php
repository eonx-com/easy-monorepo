<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Fixture\Sandbox;

use EonX\EasyEncryption\AwsCloudHsm\Configurator\AwsCloudHsmSdkConfigurator;
use EonX\EasyEncryption\AwsCloudHsm\Encryptor\AwsCloudHsmEncryptor;
use EonX\EasyEncryption\Tests\Fixture\StreamWrapper\PatchedSourceStreamWrapper;
use EonX\EasyEncryption\Tests\Stub\Module\Pkcs11ModuleStub;
use EonX\EasyEncryption\Tests\Stub\Session\Pkcs11SessionStub;
use EonX\EasyEncryption\Tests\Stub\ValueObject\Pkcs11GcmParamsStub;
use EonX\EasyEncryption\Tests\Stub\ValueObject\Pkcs11MechanismStub;
use Symfony\Component\Filesystem\Filesystem;

final readonly class CloudHsmSandbox
{
    private string $caCertFile;

    private string $clientCertFile;

    private string $clientKeyFile;

    private string $directory;

    private Filesystem $filesystem;

    public function __construct()
    {
        $this->filesystem = new Filesystem();
        $this->directory = $this->filesystem->tempnam(\sys_get_temp_dir(), 'cloudhsm') . '.d';
        $this->caCertFile = $this->directory . '/ca.crt';
        $this->clientCertFile = $this->directory . '/client.crt';
        $this->clientKeyFile = $this->directory . '/client.key';

        foreach ([$this->caCertFile, $this->clientCertFile, $this->clientKeyFile] as $filename) {
            $this->filesystem->dumpFile($filename, 'some-content');
        }
    }

    public function getCaCertFile(): string
    {
        return $this->caCertFile;
    }

    public function getClientCertFile(): string
    {
        return $this->clientCertFile;
    }

    public function getClientKeyFile(): string
    {
        return $this->clientKeyFile;
    }

    public function getDirectory(): string
    {
        return $this->directory;
    }

    public function getSdkConfig(): array
    {
        /** @var array $config */
        $config = \json_decode(
            $this->filesystem->readFile($this->getSdkConfigFile()),
            true,
            flags: \JSON_THROW_ON_ERROR
        );

        return $config;
    }

    public function hasSdkConfig(): bool
    {
        return $this->filesystem->exists($this->getSdkConfigFile());
    }

    public function installConfigureTool(string $script): void
    {
        $filename = $this->directory . '/bin/configure-pkcs11';
        $this->filesystem->dumpFile($filename, "#!/bin/sh\n" . $script);
        $this->filesystem->chmod($filename, 0o755);
    }

    public function loadConfigurator(): void
    {
        PatchedSourceStreamWrapper::loadClass(AwsCloudHsmSdkConfigurator::class, [
            '/opt/cloudhsm' => $this->directory,
        ]);
    }

    public function loadEncryptor(): void
    {
        PatchedSourceStreamWrapper::loadClass(AwsCloudHsmEncryptor::class, [
            '/opt/cloudhsm' => $this->directory,
        ]);
    }

    public function loadEncryptorWithPkcs11Stubs(): void
    {
        PatchedSourceStreamWrapper::loadClass(AwsCloudHsmEncryptor::class, [
            'use Pkcs11\GcmParams;' => \sprintf('use %s as GcmParams;', Pkcs11GcmParamsStub::class),
            'use Pkcs11\Mechanism;' => \sprintf('use %s as Mechanism;', Pkcs11MechanismStub::class),
            'use Pkcs11\Module;' => \sprintf('use %s as Module;', Pkcs11ModuleStub::class),
            'use Pkcs11\Session;' => \sprintf('use %s as Session;', Pkcs11SessionStub::class),
        ]);
    }

    public function remove(): void
    {
        $this->filesystem->remove([$this->directory, \substr($this->directory, 0, -2)]);
    }

    public function removeSdkConfig(): void
    {
        $this->filesystem->remove($this->getSdkConfigFile());
    }

    private function getSdkConfigFile(): string
    {
        return $this->directory . '/etc/cloudhsm-pkcs11.cfg';
    }
}
