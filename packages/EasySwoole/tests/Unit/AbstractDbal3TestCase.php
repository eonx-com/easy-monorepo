<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit;

use Composer\InstalledVersions;

/**
 * @todo Remove when Doctrine DBAL 3 support is dropped
 */
abstract class AbstractDbal3TestCase extends AbstractDatabaseServerTestCase
{
    protected const string DBAL3_FILENAME = __DIR__ . '/../Fixture/dbal3/driver.stub';

    private const string INI_SCAN_DIR = 'PHP_INI_SCAN_DIR';

    private static string|false $iniScanDir = false;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        // The openswoole/core package < 22.2 has deprecated code in the file that Composer loads, and PHPUnit reports it as an
        // error of the test in a separate process
        self::$iniScanDir = \getenv(self::INI_SCAN_DIR);
        \putenv(\sprintf('%s=%s:%s', self::INI_SCAN_DIR, self::$iniScanDir, __DIR__ . '/../Fixture/config'));
    }

    public static function tearDownAfterClass(): void
    {
        \putenv(
            self::$iniScanDir === false
                ? self::INI_SCAN_DIR
                : \sprintf('%s=%s', self::INI_SCAN_DIR, self::$iniScanDir)
        );

        parent::tearDownAfterClass();
    }

    protected static function isDbal3Installed(): bool
    {
        return \version_compare((string) InstalledVersions::getVersion('doctrine/dbal'), '4.0.0', '<');
    }

    protected static function loadDbal3(): void
    {
        if (self::isDbal3Installed() === false) {
            require self::DBAL3_FILENAME;
        }
    }
}
