<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Caching\Factory;

use EonX\EasySwoole\Caching\Adapter\SwooleTableAdapter;
use EonX\EasySwoole\Caching\Factory\SwooleTableAdapterFactory;
use EonX\EasySwoole\Caching\Helper\CacheTableHelper;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Marshaller\DefaultMarshaller;
use Symfony\Component\Cache\Marshaller\DeflateMarshaller;

#[RequiresPhpExtension('openswoole')]
final class SwooleTableAdapterFactoryTest extends AbstractUnitTestCase
{
    use PrivatePropertyAccessTrait;

    private array $server = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->server = $_SERVER;
        CacheTableHelper::createCacheTables(['some_table'], 10);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;

        parent::tearDown();
    }

    public function testItCreatesArrayAdapterWhenTableDoesNotExist(): void
    {
        /** @var \Symfony\Component\Cache\Adapter\ArrayAdapter $result */
        $result = new SwooleTableAdapterFactory()('missing_table', 60);

        $expectedExpiry = \time() + 60;
        $result->save($result->getItem('some_key')->set('some-value'));
        self::assertInstanceOf(ArrayAdapter::class, $result);
        /** @var array<string, float> $expiries */
        $expiries = self::getPrivatePropertyValue($result, 'expiries');
        self::assertEqualsWithDelta($expectedExpiry, $expiries['some_key'], 2);
    }

    public function testItCreatesSwooleTableAdapter(): void
    {
        /** @var \EonX\EasySwoole\Caching\Adapter\SwooleTableAdapter $result */
        $result = new SwooleTableAdapterFactory()('some_table', 60, new DeflateMarshaller(new DefaultMarshaller()));

        $expectedExpiry = \time() + 60;
        $result->save($result->getItem('some_key')->set('some-value'));
        /** @var array{expiry: int, value: string} $row */
        $row = CacheTableHelper::get('some_table')?->get('some_key');
        self::assertInstanceOf(SwooleTableAdapter::class, $result);
        self::assertEqualsWithDelta($expectedExpiry, $row['expiry'], 2);
        self::assertStringContainsString('some-value', (string) \gzinflate($row['value']));
    }

    public function testItCreatesSwooleTableAdapterWithDefaultMarshaller(): void
    {
        /** @var \EonX\EasySwoole\Caching\Adapter\SwooleTableAdapter $result */
        $result = new SwooleTableAdapterFactory()('some_table', 60);

        $result->save($result->getItem('some_key')->set('some-value'));
        self::assertSame(\serialize('some-value'), CacheTableHelper::get('some_table')?->get('some_key', 'value'));
    }

    public function testItOutputsWarningWhenTableDoesNotExist(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            (new EonX\EasySwoole\Caching\Factory\SwooleTableAdapterFactory())('missing_table');
            PHP);

        self::assertSame(
            '[php.swoole] SwooleTable "missing_table" does not exist, make sure you have set it in your easy_swoole '
            . 'config. The ArrayAdapter will be used instead.' . \PHP_EOL,
            $output
        );
    }
}
