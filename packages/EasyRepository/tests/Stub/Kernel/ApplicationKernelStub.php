<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Stub\Kernel;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel;

final class ApplicationKernelStub extends Kernel
{
    use MicroKernelTrait;

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 2) . '/Fixture/app';
    }
}
