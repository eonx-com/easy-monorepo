<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Application;

use Carbon\CarbonImmutable;
use Doctrine\DBAL\Connection;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use EonX\EasyTest\Common\Trait\MessengerAssertionsTrait;
use EonX\EasyTest\HttpClient\Trait\HttpClientUnitTestTrait;
use EonX\EasyWebhook\Common\Client\WebhookClientInterface;
use EonX\EasyWebhook\Doctrine\Provider\DoctrineDbalStatementProvider;
use EonX\EasyWebhook\Tests\Fixture\App\Kernel\ApplicationKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

abstract class AbstractApplicationTestCase extends KernelTestCase
{
    use ContainerServiceTrait;
    use HttpClientUnitTestTrait;
    use MessengerAssertionsTrait;

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $varDir = __DIR__ . '/../Fixture/app/var';

        if ($filesystem->exists($varDir)) {
            $filesystem->remove($varDir);
        }
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    protected static function createDoctrineTables(): void
    {
        $connection = self::getService(Connection::class);

        foreach (self::getService(DoctrineDbalStatementProvider::class)->migrateStatements() as $statement) {
            $connection->executeStatement($statement);
        }
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        return new ApplicationKernel($options['environment'] ?? 'test', $options['debug'] ?? false);
    }

    protected static function getWebhookClient(): WebhookClientInterface
    {
        /** @var \EonX\EasyWebhook\Common\Client\WebhookClientInterface $client */
        $client = self::getService('test.webhook_client');

        return $client;
    }
}
