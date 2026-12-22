<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\Bundle;

use EonX\EasyActivity\Common\Enum\ActivityAction;
use EonX\EasyActivity\Common\Logger\ActivityLoggerInterface;
use EonX\EasyActivity\Common\Serializer\ActivitySubjectDataSerializerInterface;
use EonX\EasyActivity\Doctrine\Provider\DoctrineDbalStatementProvider;
use EonX\EasyActivity\EasyDoctrine\Subscriber\EasyDoctrineEntityEventsSubscriberInterface;
use EonX\EasyActivity\Tests\Fixture\App\Entity\ActivityLog;
use EonX\EasyActivity\Tests\Fixture\App\Entity\ActivityLogEntity;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Article;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Comment;
use EonX\EasyActivity\Tests\Fixture\App\Entity\User;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyDoctrine\EntityEvent\Listener\EntityEventListener;
use EonX\EasyEncryption\Encryptable\Attribute\EncryptableField;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use stdClass;
use Symfony\Component\Config\Definition\Exception\InvalidTypeException;

final class EasyActivityBundleTest extends AbstractUnitTestCase
{
    /**
     * @see testBootKernelThrowsExceptionWhenConfigIsInvalid
     */
    public static function provideInvalidConfigs(): iterable
    {
        /**
         * @see packages/EasyActivity/tests/Fixture/app/config/packages/invalid_allowed_actions
         */
        yield 'allowed action is neither a string nor an ActivityAction' => [
            'environment' => 'invalid_allowed_actions',
            'expectedMessage' => 'Value of allowed action should be a string type or instance of ActivityAction.',
        ];

        /**
         * @see packages/EasyActivity/tests/Fixture/app/config/packages/invalid_allowed_properties
         */
        yield 'named allowed property is not an array' => [
            'environment' => 'invalid_allowed_properties',
            'expectedMessage' => 'Value of named property should be an array type.',
        ];

        /**
         * @see packages/EasyActivity/tests/Fixture/app/config/packages/invalid_nested_object_allowed_properties
         */
        yield 'nested object allowed properties are not an array' => [
            'environment' => 'invalid_nested_object_allowed_properties',
            'expectedMessage' => 'Property should be an array type',
        ];
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/no_easy_doctrine_bundle
     */
    public function testActivityLoggerStoresEntryWhenEasyDoctrineBundleIsNotEnabled(): void
    {
        self::bootKernel(['environment' => 'no_easy_doctrine_bundle']);
        $this->initDatabase();

        self::getService(ActivityLoggerInterface::class)->addActivityLogEntry(
            ActivityAction::Update,
            new Article()
                ->setId('some-article-id'),
            ['title' => ['Old title', 'New title']]
        );

        self::assertEntityCount(ActivityLog::class, 1, [
            'action' => 'update',
            'subjectId' => 'some-article-id',
        ]);
    }

    #[DataProvider('provideInvalidConfigs')]
    public function testBootKernelThrowsExceptionWhenConfigIsInvalid(
        string $environment,
        string $expectedMessage,
    ): void {
        $this->expectException(InvalidTypeException::class);
        $this->expectExceptionMessage($expectedMessage);

        self::bootKernel(['environment' => $environment]);
    }

    #[IgnoreDeprecations]
    public function testDefaultConfigStoresAllPropertiesInDefaultTable(): void
    {
        self::bootKernel(['environment' => 'default_config']);
        $connection = self::getEntityManager()->getConnection();
        foreach (new DoctrineDbalStatementProvider($connection, 'easy_activity_logs')->migrateStatements() as $sql) {
            $connection->executeStatement($sql);
        }

        self::getService(ActivityLoggerInterface::class)->addActivityLogEntry(
            ActivityAction::Update,
            new ActivityLogEntity('some-subject-id', 'some-subject-type', []),
            [
                'name' => ['Old name', 'New name'],
                'updatedAt' => ['yesterday', 'today'],
            ]
        );

        self::assertSame(
            [
                [
                    'subject_id' => 'some-subject-id',
                    'subject_data' => '{"name":"New name","updatedAt":"today"}',
                    'subject_old_data' => '{"name":"Old name","updatedAt":"yesterday"}',
                ],
            ],
            $connection->fetchAllAssociative(
                'SELECT subject_id, subject_data, subject_old_data FROM easy_activity_logs'
            )
        );
    }

    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/no_easy_doctrine_bundle
     */
    public function testEasyDoctrineSubscriberIsNotRegisteredWhenEasyDoctrineBundleIsNotEnabled(): void
    {
        self::bootKernel(['environment' => 'no_easy_doctrine_bundle']);

        $result = self::getContainer()->has(EasyDoctrineEntityEventsSubscriberInterface::class);

        self::assertFalse($result);
    }

    #[RunInSeparateProcess]
    public function testEncryptableFieldsAreNotMaskedWhenEncryptableFieldClassDoesNotExist(): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader): void {
                if ($class !== EncryptableField::class) {
                    $autoloader($class);
                }
            });
        }
        self::bootKernel(['environment' => 'encryptable_field_class_not_found']);

        $sut = self::getService(ActivitySubjectDataSerializerInterface::class);

        $result = $sut->serialize(
            ['creditCard' => '9999-8888-7777-6666'],
            new ActivityLogEntity('some-user-id', User::class, [])
        );

        self::assertSame('{"creditCard":"9999-8888-7777-6666"}', $result);
    }

    public function testItSucceedsPrependConfig(): void
    {
        self::bootKernel(['environment' => 'config_prepend']);
        $sut = self::getService(EntityEventListener::class);

        $trackableEntities = self::getPrivatePropertyValue($sut, 'trackableEntities');

        self::assertSame(
            [
                stdClass::class,
                Article::class,
                Comment::class,
            ],
            $trackableEntities
        );
    }
}
