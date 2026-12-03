<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Stub\Generator;

use Symfony\Component\Scheduler\Generator\MessageGeneratorInterface;

final class MessageGeneratorStub implements MessageGeneratorInterface
{
    public function getMessages(): iterable
    {
        return [];
    }
}
