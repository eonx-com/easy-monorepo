<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\SessionHandler;

use Doctrine\ORM\EntityManagerInterface;
use EonX\EasySwoole\Doctrine\SessionHandler\DatabaseSessionHandler;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;

final class DatabaseSessionHandlerTest extends AbstractUnitTestCase
{
    public function testCreateSidSucceedsWithoutDatabaseConnection(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())
            ->method(self::anything());
        $sessionHandler = new DatabaseSessionHandler($entityManager);

        $result = $sessionHandler->create_sid();

        self::assertMatchesRegularExpression('/^[a-zA-Z0-9,-]+$/', $result);
    }
}
