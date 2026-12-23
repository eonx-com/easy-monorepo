<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\AwsRds\Provider;

use EonX\EasyDoctrine\AwsRds\Exception\CouldNotDownloadRdsCombinedCaException;
use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsCertificateAuthorityProvider;
use EonX\EasyDoctrine\Tests\Fixture\App\StreamWrapper\HttpsStreamWrapper;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Symfony\Component\Filesystem\Filesystem;

final class AwsRdsCertificateAuthorityProviderTest extends AbstractUnitTestCase
{
    private const string CA_DIR = __DIR__ . '/../../../../Fixture/app/var/ca';

    private const string CA_PATH = self::CA_DIR . '/some-ca.pem';

    protected function tearDown(): void
    {
        HttpsStreamWrapper::restore();
        new Filesystem()
            ->remove(self::CA_DIR);

        parent::tearDown();
    }

    public function testGetCertificateAuthorityPathDownloadsMissingFileOnce(): void
    {
        HttpsStreamWrapper::register('some-certificate');
        $provider = new AwsRdsCertificateAuthorityProvider(self::CA_PATH);

        $firstResult = $provider->getCertificateAuthorityPath();
        $secondResult = $provider->getCertificateAuthorityPath();

        self::assertSame(self::CA_PATH, $firstResult);
        self::assertSame(self::CA_PATH, $secondResult);
        self::assertStringEqualsFile(self::CA_PATH, 'some-certificate');
        self::assertSame(
            ['https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem'],
            HttpsStreamWrapper::getRequestedUrls()
        );
    }

    public function testGetCertificateAuthorityPathLogsDownload(): void
    {
        HttpsStreamWrapper::register('some-certificate');
        $logHandler = new TestHandler();
        $provider = new AwsRdsCertificateAuthorityProvider(
            self::CA_PATH,
            new Logger('some-channel', [$logHandler])
        );

        $provider->getCertificateAuthorityPath();

        self::assertSame(
            [
                'Resolving AWS RDS CA path',
                'CA file does not exist',
                'Downloaded RDS CA from public URL',
                'Created CA file',
            ],
            \array_column($logHandler->getRecords(), 'message')
        );
    }

    public function testGetCertificateAuthorityPathThrowsExceptionWhenDownloadedFileIsEmpty(): void
    {
        HttpsStreamWrapper::register('');
        $provider = new AwsRdsCertificateAuthorityProvider(self::CA_PATH);

        $this->safeCall(static function () use ($provider): void {
            $provider->getCertificateAuthorityPath();
        });

        $this->assertThrownException(
            CouldNotDownloadRdsCombinedCaException::class,
            0,
            expectedMessage: 'Could not download RDS Combined CA'
        );
        self::assertFileDoesNotExist(self::CA_PATH);
    }
}
