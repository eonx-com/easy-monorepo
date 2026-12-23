<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Stub\Provider;

use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsAuthTokenProviderInterface;
use Monolog\Handler\TestHandler;
use Monolog\Logger;

final readonly class AwsRdsAuthTokenProviderStub implements AwsRdsAuthTokenProviderInterface
{
    public function __construct(
        private TestHandler $handler = new TestHandler(),
    ) {}

    public function provide(array $params): string
    {
        new Logger('test', [$this->handler])
            ->debug(\sprintf('Token is provided for %s', $params['user']));

        return 'some-token';
    }
}
