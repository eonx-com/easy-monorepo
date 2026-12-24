<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\Asset\Package;

use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Symfony\Component\Asset\Packages;

#[WithEnvironmentVariable('ASSETS_URL', 'https://assets.example.com/')]
final class PrefixedUrlPackageTest extends AbstractApplicationTestCase
{
    public function testGetUrlDoesNotChangePackageWithUrl(): void
    {
        self::assertSame('https://other.example.com/some.css', self::getPackages()->getUrl('some.css', 'url'));
    }

    public function testGetUrlDoesNotUseSeparateDomainWhenItIsDisabled(): void
    {
        self::bootKernel([
            'environment' => 'test_features_disabled',
        ]);

        self::assertSame('/static/some.css', self::getPackages()->getUrl('some.css', 'path'));
    }

    public function testGetUrlUsesSeparateDomainForEachPackageWithPath(): void
    {
        self::assertSame(
            'https://assets.example.com/static/some.css',
            self::getPackages()->getUrl('some.css', 'path')
        );
        self::assertSame(
            'https://assets.example.com/another/some.css',
            self::getPackages()->getUrl('some.css', 'another_path')
        );
    }

    public function testGetVersionReturnsVersionOfDecoratedPackage(): void
    {
        self::assertSame('some-version', self::getPackages()->getVersion('some.css', 'path'));
        self::assertSame('another-version', self::getPackages()->getVersion('some.css', 'another_path'));
    }

    private static function getPackages(): Packages
    {
        /** @var \Symfony\Component\Asset\Packages $packages */
        $packages = self::getService('app.asset_packages');

        return $packages;
    }
}
