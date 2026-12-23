<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Stub\Configurator;

use EonX\EasyLogging\Config\AbstractLoggingConfig;
use EonX\EasyLogging\Configurator\LoggerConfiguratorInterface;
use Monolog\Handler\HandlerInterface;
use Monolog\Logger;

final class HandlerLoggerConfiguratorStub extends AbstractLoggingConfig implements LoggerConfiguratorInterface
{
    public function __construct(
        private readonly HandlerInterface $handler,
    ) {}

    public function configure(Logger $logger): void
    {
        $logger->setHandlers([$this->handler]);
    }
}
