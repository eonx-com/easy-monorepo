<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Bundle;

use EonX\EasyTest\Messenger\Factory\InMemoryPersistentTransportFactory;
use EonX\EasyTest\Monolog\Processor\LogCollectorProcessor;
use EonX\EasyTest\Tests\Fixture\Autoloader\ClassHidingAutoloader;
use EonX\EasyTest\Tests\Stub\Kernel\KernelStub;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Transport\TransportFactoryInterface;

final class EasyTestBundleTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testItDoesNotRegisterTheLogCollectorProcessorWhenMonologIsNotInstalled(): void
    {
        ClassHidingAutoloader::hide(LogRecord::class);
        $kernel = new KernelStub('monolog_not_installed', true);
        $kernel->boot();

        $container = $kernel->getContainer();

        self::assertFalse($container->has(LogCollectorProcessor::class));
        self::assertTrue($container->has(InMemoryPersistentTransportFactory::class));
    }

    #[RunInSeparateProcess]
    public function testItDoesNotRegisterThePersistentTransportFactoryWhenMessengerIsNotInstalled(): void
    {
        ClassHidingAutoloader::hide(TransportFactoryInterface::class);
        $kernel = new KernelStub('messenger_not_installed', true);
        $kernel->boot();

        $container = $kernel->getContainer();

        self::assertFalse($container->has(InMemoryPersistentTransportFactory::class));
        self::assertTrue($container->has(LogCollectorProcessor::class));
    }

    public function testItRegistersThePersistentTransportFactory(): void
    {
        $kernel = new KernelStub('test', true);
        $kernel->boot();

        $factory = $kernel->getContainer()
            ->get(InMemoryPersistentTransportFactory::class);

        self::assertInstanceOf(InMemoryPersistentTransportFactory::class, $factory);
    }
}
