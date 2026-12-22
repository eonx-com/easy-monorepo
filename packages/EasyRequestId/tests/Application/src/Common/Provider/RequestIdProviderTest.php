<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\Common\Provider;

use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use Symfony\Component\Uid\Uuid;

final class RequestIdProviderTest extends AbstractApplicationTestCase
{
    public function testResetSucceeds(): void
    {
        self::bootKernel();
        self::handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);
        $sut = self::getContainer()->get(RequestIdProviderInterface::class);

        self::getContainer()->get('services_resetter')
            ->reset();

        self::assertTrue(Uuid::isValid($sut->getCorrelationId()));
        self::assertTrue(Uuid::isValid($sut->getRequestId()));
    }
}
