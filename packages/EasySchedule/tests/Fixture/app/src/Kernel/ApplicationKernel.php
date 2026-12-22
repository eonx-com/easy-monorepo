<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Fixture\App\Kernel;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel;

final class ApplicationKernel extends Kernel
{
    use MicroKernelTrait;

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 2);
    }

    protected function getKernelParameters(): array
    {
        $parameters = parent::getKernelParameters();
        unset($parameters['.kernel.config_dir']);

        return $parameters;
    }
}
