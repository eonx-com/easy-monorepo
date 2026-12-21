<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\SessionHandler;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyDoctrine\SessionHandler\OrmSessionHandler;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;

final class OrmSessionHandlerTest extends AbstractUnitTestCase
{
    public function testCreateSidSucceedsWithoutDatabaseConnection(): void
    {
        $managerRegistry = $this->createMock(ManagerRegistry::class);
        $managerRegistry->expects(self::never())
            ->method(self::anything());
        $sessionHandler = new OrmSessionHandler($managerRegistry);

        $result = $sessionHandler->create_sid();

        self::assertMatchesRegularExpression('/^[a-zA-Z0-9,-]+$/', $result);
    }
}
