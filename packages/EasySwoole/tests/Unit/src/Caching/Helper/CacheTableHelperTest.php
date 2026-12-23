<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Caching\Helper;

use EonX\EasySwoole\Caching\Helper\CacheTableHelper;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Throwable;
use UnexpectedValueException;

#[RequiresPhpExtension('openswoole')]
final class CacheTableHelperTest extends AbstractUnitTestCase
{
    private array $server = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->server = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;

        parent::tearDown();
    }

    /**
     * @see testCreateCacheTablesFails
     */
    public static function provideInvalidConfigs(): iterable
    {
        yield 'duplicated table' => [
            'config' => ['some_table', 'some_table'],
            'expectedMessage' => 'Cache table "some_table" already exists',
        ];

        yield 'wrong type of sizes' => [
            'config' => [
                'some_table' => 100,
            ],
            'expectedMessage' => 'Cache table "some_table" sizes must be an array, "integer" given',
        ];
    }

    /**
     * @see testCreateCacheTablesSetsSizes
     */
    public static function provideTableSizes(): iterable
    {
        yield 'default sizes' => [
            'config' => ['some_table'],
            'expectedTableSize' => 64,
            'expectedMaxValueLength' => 10000,
        ];

        yield 'named sizes' => [
            'config' => [
                'some_table' => [
                    'column_size' => 16,
                    'table_size' => 128,
                ],
            ],
            'expectedTableSize' => 128,
            'expectedMaxValueLength' => 16,
        ];

        yield 'positional sizes' => [
            'config' => [
                'some_table' => [256, 32],
            ],
            'expectedTableSize' => 256,
            'expectedMaxValueLength' => 32,
        ];
    }

    #[DataProvider('provideInvalidConfigs')]
    public function testCreateCacheTablesFails(array $config, string $expectedMessage): void
    {
        $this->expectExceptionObject(new UnexpectedValueException($expectedMessage));

        CacheTableHelper::createCacheTables($config, 10);
    }

    #[DataProvider('provideTableSizes')]
    public function testCreateCacheTablesSetsSizes(
        array $config,
        int $expectedTableSize,
        int $expectedMaxValueLength,
    ): void {
        CacheTableHelper::createCacheTables($config, 10);

        $table = CacheTableHelper::get('some_table');
        $table?->set('some_key', ['value' => \str_repeat('a', $expectedMaxValueLength)]);
        $tooLongValue = \str_repeat('a', $expectedMaxValueLength + 1);

        try {
            $table?->set('other_key', ['value' => $tooLongValue]);
        } catch (Throwable) {
        }

        self::assertNotSame($tooLongValue, $table?->get('other_key', 'value'));
        self::assertTrue(CacheTableHelper::exists('some_table'));
        self::assertFalse(CacheTableHelper::exists('other_table'));
        self::assertSame($expectedTableSize, $table?->getSize());
        self::assertSame(\str_repeat('a', $expectedMaxValueLength), $table->get('some_key', 'value'));
    }

    public function testTickDoesNothingWithoutTables(): void
    {
        $server = $_SERVER;

        CacheTableHelper::tick();

        self::assertSame($server, $_SERVER);
    }

    public function testTickKeepsExpiredRecordsBeforeMaximumTickCount(): void
    {
        CacheTableHelper::createCacheTables(['some_table'], 2);
        $table = CacheTableHelper::get('some_table');
        $table?->set('expired_key', ['expiry' => \time() - 1]);

        CacheTableHelper::tick();

        self::assertTrue($table?->exists('expired_key'));
    }

    public function testTickRemovesExpiredRecordsAtMaximumTickCount(): void
    {
        CacheTableHelper::createCacheTables(['other_table', 'missing_table', 'some_table'], 1);
        unset($_SERVER['easy_swoole_cache_table_missing_table']);
        $table = CacheTableHelper::get('some_table');
        $table?->set('expired_key', ['expiry' => \time() - 1]);
        $otherTable = CacheTableHelper::get('other_table');
        $otherTable?->set('expired_key', ['expiry' => \time() - 1]);
        $table?->set('other_expired_key', ['expiry' => \time() - 1]);
        $table?->set('valid_key', ['expiry' => \time() + 60]);

        CacheTableHelper::tick();

        self::assertFalse($table?->exists('expired_key'));
        self::assertFalse($table->exists('other_expired_key'));
        self::assertFalse($otherTable?->exists('expired_key'));
        self::assertTrue($table->exists('valid_key'));
    }
}
