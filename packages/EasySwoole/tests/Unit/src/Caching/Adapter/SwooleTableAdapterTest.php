<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Caching\Adapter;

use EonX\EasySwoole\Caching\Adapter\SwooleTableAdapter;
use EonX\EasySwoole\Caching\Helper\CacheTableHelper;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use InvalidArgumentException;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresPhpExtension('openswoole')]
final class SwooleTableAdapterTest extends AbstractUnitTestCase
{
    private array $server = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->server = $_SERVER;
        CacheTableHelper::createCacheTables(['some_table' => [10, 100]], 10);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;

        parent::tearDown();
    }

    public function testClearRemovesAllItems(): void
    {
        $sut = new SwooleTableAdapter('some_table', 60);
        $sut->save($sut->getItem('some_key')->set('some-value'));
        $sut->save($sut->getItem('other_key')->set('other-value'));

        $result = $sut->clear();

        self::assertTrue($result);
        self::assertCount(0, CacheTableHelper::get('some_table') ?? []);
    }

    public function testCommitSavesAllDeferredItems(): void
    {
        $sut = new SwooleTableAdapter('some_table', 60);
        $sut->saveDeferred($sut->getItem('some_key')->set('some-value'));
        $sut->saveDeferred($sut->getItem('other_key')->set('other-value'));

        $result = $sut->commit();

        self::assertTrue($result);
        $table = CacheTableHelper::get('some_table');
        self::assertTrue($table?->exists('some_key'));
        self::assertTrue($table->exists('other_key'));
    }

    public function testDeleteItemsRemovesOnlyGivenItems(): void
    {
        $sut = new SwooleTableAdapter('some_table', 60);
        $sut->save($sut->getItem('first_key')->set('first-value'));
        $sut->save($sut->getItem('some_key')->set('some-value'));
        $sut->save($sut->getItem('other_key')->set('other-value'));

        $result = $sut->deleteItems(['missing_key', 'first_key', 'some_key']);

        self::assertTrue($result);
        self::assertFalse($sut->hasItem('first_key'));
        self::assertFalse($sut->hasItem('some_key'));
        self::assertTrue($sut->hasItem('other_key'));
    }

    public function testGetItemRemovesExpiredItem(): void
    {
        $sut = new SwooleTableAdapter('some_table', 60);
        $sut->save($sut->getItem('some_key')->set('some-value'));
        $table = CacheTableHelper::get('some_table');
        $table?->set('some_key', ['expiry' => \time() - 1]);

        $result = $sut->getItem('some_key');

        self::assertFalse($result->isHit());
        self::assertFalse($table?->exists('some_key'));
    }

    public function testGetItemReturnsSavedValue(): void
    {
        $sut = new SwooleTableAdapter('some_table', 30);
        $expectedExpiry = \time() + 30;

        $sut->save($sut->getItem('some_key')->set(['some' => 'value']));

        $result = $sut->getItem('some_key');
        self::assertTrue($result->isHit());
        self::assertSame(['some' => 'value'], $result->get());
        self::assertEqualsWithDelta(
            $expectedExpiry,
            CacheTableHelper::get('some_table')?->get('some_key', 'expiry'),
            1
        );
    }

    public function testGetItemsReturnsValidItemsAfterMissingAndExpiredItems(): void
    {
        $sut = new SwooleTableAdapter('some_table', 60);
        $sut->save($sut->getItem('expired_key')->set('expired-value'));
        $sut->save($sut->getItem('valid_key')->set('valid-value'));
        $sut->save($sut->getItem('other_valid_key')->set('other-value'));
        CacheTableHelper::get('some_table')?->set('expired_key', ['expiry' => \time() - 1]);

        $values = [];

        foreach ($sut->getItems(['missing_key', 'expired_key', 'valid_key', 'other_valid_key']) as $key => $item) {
            if ($item->isHit()) {
                $values[$key] = $item->get();
            }
        }

        self::assertSame(['valid_key' => 'valid-value', 'other_valid_key' => 'other-value'], $values);
    }

    public function testItFailsWhenTableDoesNotExist(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException(
            'SwooleTable "missing_table" does not exist, make sure you have set it in your easy_swoole config'
        ));

        new SwooleTableAdapter('missing_table');
    }

    public function testItLogsErrorWhenTableIsGone(): void
    {
        $handler = new TestHandler();
        $sut = new SwooleTableAdapter('some_table', 60);
        $sut->setLogger(new Logger('test', [$handler]));
        unset($_SERVER['easy_swoole_cache_table_some_table']);

        $result = $sut->hasItem('some_key');

        self::assertFalse($result);
        self::assertTrue($handler->hasWarningThatContains('Cache table "some_table" does not exist.'));
    }

    public function testSaveFailsWhenValueIsTooLong(): void
    {
        $handler = new TestHandler();
        $sut = new SwooleTableAdapter('some_table', 60);
        $sut->setLogger(new Logger('test', [$handler]));

        $result = $sut->save($sut->getItem('some_key')->set(\str_repeat('a', 200)));

        self::assertFalse($result);
        self::assertTrue($handler->hasWarningThatContains('Could not save ids some_key'));
    }

    public function testSaveUsesLifetimeOfItem(): void
    {
        $sut = new SwooleTableAdapter('some_table', 60);
        $expectedExpiry = \time() + 5;

        $sut->save($sut->getItem('some_key')->set('some-value')->expiresAfter(5));

        self::assertEqualsWithDelta(
            $expectedExpiry,
            CacheTableHelper::get('some_table')?->get('some_key', 'expiry'),
            1
        );
    }
}
