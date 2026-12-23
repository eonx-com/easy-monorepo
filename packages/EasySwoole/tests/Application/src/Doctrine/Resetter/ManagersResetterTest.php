<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Doctrine\Resetter;

use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySwoole\Tests\Fixture\App\Entity\SomeEntity;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ManagersResetterTest extends AbstractApplicationTestCase
{
    /**
     * @see testItResetsManagersAfterRequest
     */
    public static function provideEnvironments(): iterable
    {
        yield 'connections are not reset' => [
            'environment' => 'dbal_connections_not_reset',
            'isConnectedAfterReset' => true,
        ];

        yield 'connections are reset by default' => [
            'environment' => 'reset_services_disabled',
            'isConnectedAfterReset' => false,
        ];
    }

    public function testItIgnoresRequestWithoutEasySwoole(): void
    {
        /** @var \EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel $kernel */
        $kernel = self::bootKernel();
        $entity = new SomeEntity();
        self::getEntityManager()->persist($entity);

        $kernel->terminate(Request::create('/some-text'), new Response());

        self::assertTrue(self::getEntityManager()->contains($entity));
    }

    #[DataProvider('provideEnvironments')]
    public function testItResetsManagersAfterRequest(string $environment, bool $isConnectedAfterReset): void
    {
        /** @var \EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel $kernel */
        $kernel = self::bootKernel(['environment' => $environment]);
        $connection = self::getEntityManager()->getConnection();
        $connection->getNativeConnection();
        $entity = new SomeEntity();
        self::getEntityManager()->persist($entity);

        $kernel->terminate(self::createEasySwooleRequest('/some-text'), new Response());

        self::assertFalse(self::getEntityManager()->contains($entity));
        self::assertSame($isConnectedAfterReset, $connection->isConnected());
    }
}
