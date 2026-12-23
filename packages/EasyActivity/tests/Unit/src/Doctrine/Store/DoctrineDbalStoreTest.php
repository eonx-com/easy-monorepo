<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\Doctrine\Store;

use Carbon\CarbonImmutable;
use EonX\EasyActivity\Common\Entity\ActivityLogEntry;
use EonX\EasyActivity\Common\Entity\Actor;
use EonX\EasyActivity\Common\Store\StoreInterface;
use EonX\EasyActivity\Common\ValueObject\ActivitySubjectData;
use EonX\EasyActivity\Tests\Fixture\App\Entity\ActivityLogEntity;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;

final class DoctrineDbalStoreTest extends AbstractUnitTestCase
{
    public function testStoreWritesEachFieldToItsColumn(): void
    {
        $this->initDatabase();
        $logEntry = new ActivityLogEntry()
            ->setAction('some-action')
            ->setActor(new Actor('some-actor-type', 'some-actor-id', 'some-actor-name'))
            ->setCreatedAt(new CarbonImmutable('2025-01-01 10:00:00.123456 UTC'))
            ->setSubject(new ActivityLogEntity('some-subject-id', 'some-subject-type', []))
            ->setSubjectData(new ActivitySubjectData('some-data', 'some-old-data'))
            ->setUpdatedAt(new CarbonImmutable('2025-01-02 11:00:00.654321 UTC'));
        $sut = self::getService(StoreInterface::class);

        $sut->store($logEntry);

        self::assertSame(
            [
                [
                    'action' => 'some-action',
                    'actor_id' => 'some-actor-id',
                    'actor_name' => 'some-actor-name',
                    'actor_type' => 'some-actor-type',
                    'created_at' => '2025-01-01 10:00:00.123456',
                    'subject_data' => 'some-data',
                    'subject_id' => 'some-subject-id',
                    'subject_old_data' => 'some-old-data',
                    'subject_type' => 'some-subject-type',
                    'updated_at' => '2025-01-02 11:00:00.654321',
                ],
            ],
            self::getEntityManager()->getConnection()->fetchAllAssociative(
                'SELECT action, actor_id, actor_name, actor_type, created_at, subject_data, subject_id,'
                . ' subject_old_data, subject_type, updated_at FROM activity_logs'
            )
        );
    }
}
