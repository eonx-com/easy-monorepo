<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Common\Listener;

use Carbon\CarbonImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\Mapping\RuntimeReflectionService;
use EonX\EasyDoctrine\Common\Listener\TimestampableListener;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;

final class TimestampableListenerTest extends AbstractUnitTestCase
{
    public function testItDoesNotMapFieldsOfMappedSuperclass(): void
    {
        $classMetadata = new ClassMetadata(Category::class);
        $classMetadata->initializeReflection(new RuntimeReflectionService());
        $classMetadata->isMappedSuperclass = true;

        new TimestampableListener()
            ->loadClassMetadata(new LoadClassMetadataEventArgs($classMetadata, self::getEntityManager()));

        self::assertSame([], $classMetadata->getFieldNames());
        self::assertSame([], $classMetadata->lifecycleCallbacks);
    }

    public function testItDoesNotMapFieldsWithoutReflectionClass(): void
    {
        $classMetadata = new ClassMetadata(Category::class);

        new TimestampableListener()
            ->loadClassMetadata(new LoadClassMetadataEventArgs($classMetadata, self::getEntityManager()));

        self::assertSame([], $classMetadata->getFieldNames());
        self::assertSame([], $classMetadata->lifecycleCallbacks);
    }

    public function testItKeepsExistingFieldMapping(): void
    {
        $classMetadata = new ClassMetadata(Category::class);
        $classMetadata->initializeReflection(new RuntimeReflectionService());
        $classMetadata->mapField([
            'fieldName' => 'createdAt',
            'type' => Types::DATE_IMMUTABLE,
        ]);

        new TimestampableListener()
            ->loadClassMetadata(new LoadClassMetadataEventArgs($classMetadata, self::getEntityManager()));

        self::assertSame(Types::DATE_IMMUTABLE, $classMetadata->getTypeOfField('createdAt'));
        self::assertSame(Types::DATETIME_IMMUTABLE, $classMetadata->getTypeOfField('updatedAt'));
        self::assertFalse($classMetadata->isNullable('updatedAt'));
    }

    public function testItSucceeds(): void
    {
        $now = CarbonImmutable::parse('2021-11-24 12:23:34');
        CarbonImmutable::setTestNow($now);
        self::initDatabase();
        $entityManager = self::getEntityManager();
        $author = new Category()
            ->setName('Some Name');
        $entityManager->persist($author);

        $entityManager->flush();

        self::assertEntityExists(Category::class, [
            'name' => 'Some Name',
            'createdAt' => $now,
            'updatedAt' => $now,
        ]);
    }

    public function testItUpdatesOnlyUpdatedAtWhenEntityIsUpdated(): void
    {
        $createdAt = CarbonImmutable::parse('2021-11-24 12:23:34');
        $updatedAt = CarbonImmutable::parse('2021-11-25 12:23:34');
        self::initDatabase();
        $entityManager = self::getEntityManager();
        CarbonImmutable::setTestNow($createdAt);
        $category = new Category()
            ->setName('some-name');
        $entityManager->persist($category);
        $entityManager->flush();

        CarbonImmutable::setTestNow($updatedAt);
        $category->setName('some-new-name');
        $entityManager->flush();

        self::assertEquals($createdAt, $category->getCreatedAt());
        self::assertEquals($updatedAt, $category->getUpdatedAt());
        self::assertEntityExists(Category::class, [
            'createdAt' => $createdAt,
            'name' => 'some-new-name',
            'updatedAt' => $updatedAt,
        ]);
    }
}
