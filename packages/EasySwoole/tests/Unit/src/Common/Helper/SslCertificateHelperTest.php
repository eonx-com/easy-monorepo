<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Helper;

use EonX\EasySwoole\Common\Helper\SslCertificateHelper;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Symfony\Component\Filesystem\Filesystem;

final class SslCertificateHelperTest extends AbstractUnitTestCase
{
    private const string CERT_ENV_VAR = 'EASY_SWOOLE_TEST_CERTIFICATE';

    private const string KEY_ENV_VAR = 'EASY_SWOOLE_TEST_PRIVATE_KEY_PEM';

    private const int SOCK_TYPE_TCP_SSL = 513;

    protected function tearDown(): void
    {
        unset($_SERVER[self::CERT_ENV_VAR], $_SERVER[self::KEY_ENV_VAR]);

        parent::tearDown();
    }

    #[RequiresPhpExtension('openswoole')]
    public function testItKeepsExistingFiles(): void
    {
        $certFilename = __DIR__ . '/../../../../../var/ssl/cert.pem';
        $keyFilename = __DIR__ . '/../../../../../var/ssl/key.pem';
        $filesystem = new Filesystem();
        $filesystem->dumpFile($certFilename, 'existing-certificate');
        $filesystem->dumpFile($keyFilename, 'existing-key');
        $_SERVER[self::KEY_ENV_VAR] = 'other-key';

        $result = SslCertificateHelper::loadSslCertificates([
            'settings' => [
                'ssl_cert_file' => $certFilename,
                'ssl_key_file' => $keyFilename,
            ],
            'ssl_key_env_var_name' => self::KEY_ENV_VAR,
        ]);

        self::assertSame('existing-key', $filesystem->readFile($keyFilename));
        self::assertSame(self::SOCK_TYPE_TCP_SSL, $result['sock_type']);
    }

    public function testItKeepsOptionsWithoutCertificates(): void
    {
        $options = [
            'settings' => [
                'ssl_cert_file' => __DIR__ . '/../../../../../var/ssl/cert.pem',
                'ssl_key_file' => __DIR__ . '/../../../../../var/ssl/key.pem',
            ],
            'ssl_cert_env_var_name' => self::CERT_ENV_VAR,
            'ssl_key_env_var_name' => self::KEY_ENV_VAR,
        ];

        $result = SslCertificateHelper::loadSslCertificates($options);

        self::assertSame($options, $result);
    }

    public function testItSavesCertificateWithoutExtension(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            define('SWOOLE_SOCK_TCP', 1);
            define('SWOOLE_SSL', 512);
            $_ENV['CERTIFICATE'] = 'some-certificate';
            $filename = getenv('CERT_FILENAME');

            $options = EonX\EasySwoole\Common\Helper\SslCertificateHelper::loadSslCertificates([
                'settings' => [
                    'ssl_cert_file' => $filename,
                    'ssl_key_file' => '/some-missing-key.pem',
                ],
            ]);

            echo file_get_contents($filename) . ' ' . $options['sock_type'];
            PHP, ['CERT_FILENAME' => __DIR__ . '/../../../../../var/ssl/cert.pem'], 'openswoole');

        self::assertSame('some-certificate ' . self::SOCK_TYPE_TCP_SSL, $output);
    }

    public function testItSucceeds(): void
    {
        $certFilename = __DIR__ . '/../../../../../var/ssl/cert.pem';
        $keyFilename = __DIR__ . '/../../../../../var/ssl/key.pem';
        $_SERVER[self::CERT_ENV_VAR] = 'certificate';
        $_SERVER[self::KEY_ENV_VAR] = 'private-key';
        // The usual umask, which makes Filesystem::dumpFile() create 0644 files
        $umask = \umask(0o022);

        try {
            SslCertificateHelper::loadSslCertificates([
                'settings' => [
                    'ssl_cert_file' => $certFilename,
                    'ssl_key_file' => $keyFilename,
                ],
                'sock_type' => 1,
                'ssl_cert_env_var_name' => self::CERT_ENV_VAR,
                'ssl_key_env_var_name' => self::KEY_ENV_VAR,
            ]);

            self::assertSame(0o022, \umask());
        } finally {
            \umask($umask);
        }

        self::assertSame('certificate', \file_get_contents($certFilename));
        self::assertSame('private-key', \file_get_contents($keyFilename));
        self::assertSame(0o600, \fileperms($keyFilename) & 0o777);
    }
}
