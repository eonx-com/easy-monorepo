<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Stub\Kernel;

use EonX\EasySwoole\Bundle\EasySwooleBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

final class EasySwooleFrameworkKernelStub extends Kernel
{
    /**
     * @param string[] $configs
     */
    public function __construct(
        private readonly string $varDir,
        private readonly array $configs,
    ) {
        parent::__construct('test', true);
    }

    public function getCacheDir(): string
    {
        return $this->varDir . '/cache';
    }

    public function getLogDir(): string
    {
        return $this->varDir . '/log';
    }

    public function getProjectDir(): string
    {
        return $this->varDir;
    }

    /**
     * @return iterable<\Symfony\Component\HttpKernel\Bundle\BundleInterface>
     */
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new EasySwooleBundle();
    }

    /**
     * @throws \Exception
     */
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(static function (ContainerBuilder $container): void {
            $container->register('logger', NullLogger::class);
        });

        foreach ($this->configs as $config) {
            $loader->load($config);
        }
    }
}
