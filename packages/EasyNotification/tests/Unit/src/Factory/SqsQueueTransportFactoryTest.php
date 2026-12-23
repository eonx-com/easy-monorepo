<?php
declare(strict_types=1);

namespace EonX\EasyNotification\Tests\Unit\Factory;

use EonX\EasyNotification\Factory\SqsQueueTransportFactory;
use EonX\EasyNotification\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyNotification\Transport\SqsQueueTransport;
use EonX\EasyNotification\ValueObject\Config;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;

final class SqsQueueTransportFactoryTest extends AbstractUnitTestCase
{
    use PrivatePropertyAccessTrait;

    public function testCreate(): void
    {
        $config = Config::fromArray([
            ...static::$defaultConfig,
            'queueRegion' => 'eu-central-1',
        ]);

        $result = new SqsQueueTransportFactory()
            ->create($config);

        self::assertInstanceOf(SqsQueueTransport::class, $result);
        /** @var \Aws\Sqs\SqsClient $sqsClient */
        $sqsClient = self::getPrivatePropertyValue($result, 'sqs');
        self::assertSame('eu-central-1', $sqsClient->getRegion());
    }
}
