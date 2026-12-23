<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\AwsRds\CacheWarmer;

use EonX\EasyDoctrine\AwsRds\CacheWarmer\AwsRdsCertificateAuthorityCacheWarmer;
use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsCertificateAuthorityProvider;
use EonX\EasyDoctrine\Tests\Fixture\App\StreamWrapper\HttpsStreamWrapper;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Filesystem\Filesystem;

final class AwsRdsCertificateAuthorityCacheWarmerTest extends AbstractUnitTestCase
{
    private const string CA_DIR = __DIR__ . '/../../../../Fixture/app/var/ca';

    protected function tearDown(): void
    {
        new Filesystem()
            ->remove(self::CA_DIR);

        parent::tearDown();
    }

    public function testIsOptionalReturnsFalse(): void
    {
        $cacheWarmer = new AwsRdsCertificateAuthorityCacheWarmer(new AwsRdsCertificateAuthorityProvider(__FILE__));

        $result = $cacheWarmer->isOptional();

        self::assertFalse($result);
    }

    public function testWarmUpDownloadsCertificateAuthorityFile(): void
    {
        HttpsStreamWrapper::register('some-certificate');
        $caPath = self::CA_DIR . '/some-ca.pem';
        $cacheWarmer = new AwsRdsCertificateAuthorityCacheWarmer(new AwsRdsCertificateAuthorityProvider($caPath));

        try {
            $result = $cacheWarmer->warmUp('some-cache-dir');
        } finally {
            HttpsStreamWrapper::restore();
        }

        self::assertSame([], $result);
        self::assertStringEqualsFile($caPath, 'some-certificate');
    }
}
