<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\SymfonySecurity\Kernel;

use EonX\EasySecurity\SymfonySecurity\Kernel\FakeKernel;
use EonX\EasySecurity\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\HttpFoundation\Request;

final class FakeKernelTest extends AbstractUnitTestCase
{
    public function testHandleReturnsEmptyResponse(): void
    {
        $response = new FakeKernel()
            ->handle(new Request());

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('', $response->getContent());
    }
}
