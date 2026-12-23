<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Common\Listener;

use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use Symfony\Component\HttpFoundation\Request;

final class SwooleDdListenerTest extends AbstractApplicationTestCase
{
    public function testItIgnoresOtherExceptions(): void
    {
        $response = self::bootKernel()->handle(self::createEasySwooleRequest('/missing-path'));

        self::assertSame(404, $response->getStatusCode());
        self::assertNotSame('', $response->getContent());
    }

    public function testItIgnoresRequestWithoutEasySwoole(): void
    {
        $this->expectOutputRegex('/some-value/');

        $response = self::bootKernel()->handle(Request::create('/dump-and-die'));

        self::assertSame(500, $response->getStatusCode());
        self::assertNotSame('', $response->getContent());
    }

    public function testItSetsEmptyResponseAfterDump(): void
    {
        $this->expectOutputRegex('/some-value.+other-value/s');

        $response = self::bootKernel()->handle(self::createEasySwooleRequest('/dump-and-die'));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('', $response->getContent());
    }
}
