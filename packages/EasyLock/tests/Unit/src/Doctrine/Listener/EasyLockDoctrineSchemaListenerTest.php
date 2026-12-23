<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Doctrine\Listener;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\Tools\SchemaTool;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class EasyLockDoctrineSchemaListenerTest extends AbstractUnitTestCase
{
    /**
     * @see testPostGenerateSchemaDoesNotAddLockTable
     */
    public static function provideEnvironmentsWithoutLockTable(): iterable
    {
        /**
         * @see packages/EasyLock/tests/Fixture/app/config/packages/connection_not_found
         */
        yield 'locks are not stored in a database' => ['connection_not_found'];

        /**
         * @see packages/EasyLock/tests/Fixture/app/config/packages/other_connection
         */
        yield 'locks are stored in another database' => ['other_connection'];
    }

    #[DataProvider('provideEnvironmentsWithoutLockTable')]
    public function testPostGenerateSchemaDoesNotAddLockTable(string $environment): void
    {
        self::bootKernel([
            'environment' => $environment,
        ]);
        $entityManager = self::getEntityManager();
        $configuration = $entityManager->getConfiguration();
        // @todo Remove the checks when Doctrine ORM < 3.8 and Doctrine DBAL < 4.5 support is dropped
        if (\method_exists($configuration, 'setUseSchemaEditorApi') && \method_exists(Schema::class, 'edit')) {
            $configuration->setUseSchemaEditorApi(true);
        }

        $result = new SchemaTool($entityManager)
            ->getSchemaFromMetadata([]);

        self::assertFalse($result->hasTable('lock_keys'));
    }
}
