<?php
declare(strict_types=1);

namespace EonX\EasyNotification\Tests\Fixture\App\Configurator;

use EonX\EasyNotification\Configurator\AbstractQueueMessageConfigurator;
use EonX\EasyNotification\Message\MessageInterface;
use EonX\EasyNotification\Message\QueueMessageInterface;
use EonX\EasyNotification\ValueObject\Config;

final class SomeHeaderQueueMessageConfigurator extends AbstractQueueMessageConfigurator
{
    public function configure(
        Config $config,
        QueueMessageInterface $queueMessage,
        MessageInterface $message,
    ): QueueMessageInterface {
        return $queueMessage->addHeader('some-header', 'some-header-value');
    }
}
