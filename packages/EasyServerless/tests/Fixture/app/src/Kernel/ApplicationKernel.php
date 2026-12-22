<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Kernel;

use EonX\EasyServerless\Aws\Kernel\AbstractServerlessHttpKernel;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;

final class ApplicationKernel extends AbstractServerlessHttpKernel
{
    use MicroKernelTrait;

    public function getCacheDir(): string
    {
        return $this->getProjectDir() . '/var/cache/' . $this->environment;
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir() . '/var/log';
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 2);
    }
}
