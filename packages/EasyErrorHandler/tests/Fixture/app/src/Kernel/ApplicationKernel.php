<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Fixture\App\Kernel;

use EonX\EasyBugsnag\Common\Factory\ClientFactoryInterface;
use EonX\EasyErrorHandler\Tests\Fixture\App\Recorder\ReportRecorder;
use GuzzleHttp\Client;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class ApplicationKernel extends Kernel implements CompilerPassInterface
{
    use MicroKernelTrait;

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 2);
    }

    public function process(ContainerBuilder $container): void
    {
        if ($container->hasDefinition(ClientFactoryInterface::class) === false) {
            return;
        }

        $httpClient = new Definition(Client::class)
            ->setFactory([new Reference(ReportRecorder::class), 'createHttpClient']);

        $container->getDefinition(ClientFactoryInterface::class)
            ->addMethodCall('setHttpClient', [$httpClient]);
    }

    protected function getKernelParameters(): array
    {
        $parameters = parent::getKernelParameters();
        unset($parameters['.kernel.config_dir']);

        return $parameters;
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->import($this->getProjectDir() . '/config/{packages}/*.php');
        $container->import($this->getProjectDir() . '/config/{packages}/' . $this->environment . '/*.php');
        $container->import($this->getProjectDir() . '/config/{services}.php');
        $container->import($this->getProjectDir() . '/config/{services}_' . $this->environment . '.php');
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import($this->getProjectDir() . '/config/{routes}/*.php');
        $routes->import($this->getProjectDir() . '/config/{routes}.php');
    }
}
