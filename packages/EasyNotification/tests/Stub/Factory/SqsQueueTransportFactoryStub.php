<?php
declare(strict_types=1);

namespace EonX\EasyNotification\Tests\Stub\Factory;

use Aws\Sqs\SqsClient;
use EonX\EasyNotification\Factory\QueueTransportFactoryInterface;
use EonX\EasyNotification\Transport\QueueTransportInterface;
use EonX\EasyNotification\Transport\SqsQueueTransport;
use EonX\EasyNotification\ValueObject\Config;

final class SqsQueueTransportFactoryStub implements QueueTransportFactoryInterface
{
    private ?Config $lastConfig = null;

    public function __construct(
        private readonly SqsClient $sqsClient,
    ) {}

    public function create(Config $config): QueueTransportInterface
    {
        $this->lastConfig = $config;

        return new SqsQueueTransport($this->sqsClient);
    }

    public function getLastConfig(): ?Config
    {
        return $this->lastConfig;
    }
}
