<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use EonX\EasyPagination\Provider\PaginationConfigProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;

/**
 * This class has for objective to provide common features to all tests without having to update
 * the class they all extend.
 */
abstract class AbstractUnitTestCase extends TestCase
{
    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $var = __DIR__ . '/../../var';

        if ($filesystem->exists($var)) {
            $filesystem->remove($var);
        }
    }

    protected static function createSqlitePlatform(): AbstractPlatform
    {
        return DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ])->getDatabasePlatform();
    }

    protected function createConfig(
        ?string $pageAttr = null,
        ?int $pageDefault = null,
        ?string $perPageAttr = null,
        ?int $perPageDefault = null,
        ?int $perPageMax = null,
    ): PaginationConfigProvider {
        return new PaginationConfigProvider(
            $pageAttr ?? 'page',
            $pageDefault ?? 1,
            $perPageAttr ?? 'perPage',
            $perPageDefault ?? 15,
            $perPageMax
        );
    }

    protected function createServerRequest(?array $query = null): Request
    {
        $server = [
            'HTTP_HOST' => 'eonx.com',
        ];

        return new Request($query ?? [], [], [], [], [], $server);
    }
}
