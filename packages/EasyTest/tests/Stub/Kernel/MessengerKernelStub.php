<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Stub\Kernel;

use EonX\EasyTest\Bundle\EasyTestBundle;
use EonX\EasyTest\Tests\Fixture\Message\DummyMessage;
use EonX\EasyTest\Tests\Fixture\Message\FailingDummyMessage;
use EonX\EasyTest\Tests\Fixture\MessageHandler\DummyMessageHandler;
use Psr\Clock\ClockInterface;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Clock\Clock;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

final class MessengerKernelStub extends Kernel
{
    use MicroKernelTrait;

    public function getCacheDir(): string
    {
        return $this->getProjectDir() . '/var/cache/messenger_kernel_stub';
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir() . '/var/log';
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 3);
    }

    /**
     * @return iterable<\Symfony\Component\HttpKernel\Bundle\BundleInterface>
     */
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new EasyTestBundle();
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'http_method_override' => false,
            'messenger' => [
                'failure_transport' => 'failed',
                'routing' => [
                    DummyMessage::class => 'async',
                    FailingDummyMessage::class => 'async',
                ],
                'transports' => [
                    'async' => [
                        'dsn' => 'in-memory-persistent://',
                        'retry_strategy' => [
                            'delay' => 1000,
                            'jitter' => 0,
                            'max_retries' => 1,
                            'multiplier' => 1,
                        ],
                    ],
                    'failed' => 'in-memory-persistent://',
                ],
            ],
            'secret' => 'secret',
            'test' => true,
        ]);

        $services = $container->services();
        $services->set(DummyMessageHandler::class)
            ->autoconfigure();
        // Keeps the expected handler failures out of the test output
        $services->set('logger', NullLogger::class);
        // FrameworkBundle drops its "clock" service when symfony/clock is only a dev dependency, as in the
        // standalone package; the transports must follow the global clock that the trait advances
        $services->set('clock', Clock::class);
        $services->alias(ClockInterface::class, 'clock');
    }
}
