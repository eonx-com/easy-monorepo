<?php
declare(strict_types=1);

use EonX\EasyQuality\Helper\ParallelSettingsHelper;
use EonX\EasyQuality\Rector\DataProviderSeeAnnotationRector;
use EonX\EasyQuality\Rector\SingleLineCommentRector;
use EonX\EasyQuality\ValueObject\EasyQualitySetList;
use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use Rector\CodingStyle\Rector\Closure\ClosureDelegatingCallToFirstClassCallableRector;
use Rector\Config\RectorConfig;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php74\Rector\Closure\ClosureToArrowFunctionRector;
use Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector;
use Rector\Php80\Rector\ClassMethod\AddParamBasedOnParentClassMethodRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/../bin',
        __DIR__ . '/../config',
        __DIR__ . '/../monorepo',
        __DIR__ . '/../monorepo-builder.php',
        __DIR__ . '/../packages',
        __DIR__ . '/../tests',
        __DIR__ . '/tests',
        __DIR__ . '/ecs.php',
        __DIR__ . '/rector.php',
    ])
    ->withParallel(
        ParallelSettingsHelper::getTimeoutSeconds(),
        ParallelSettingsHelper::getMaxNumberOfProcess(),
        ParallelSettingsHelper::getJobSize()
    )
    ->withImportNames(importDocBlockNames: false)
    ->withPhpSets(php84: true)
    ->withCache(__DIR__ . '/var/cache/rector', FileCacheStorage::class)
    ->withBootstrapFiles([
        __DIR__ . '/../vendor/autoload.php',
        __DIR__ . '/stubs/pcntl.php.stub',
    ])
    ->withSets([
        EasyQualitySetList::RECTOR,
        EasyQualitySetList::RECTOR_PHPUNIT_12,
    ])
    ->withSkip([
        AddParamBasedOnParentClassMethodRector::class => [
            // @todo Remove when Doctrine DBAL 3 support is dropped
            'packages/EasyBugsnag/src/Doctrine/Statement/BreadcrumbLoggerDbal3Statement.php',
            'packages/EasyBugsnag/src/Doctrine/Statement/BreadcrumbLoggerStatement.php',
            'packages/EasySwoole/src/Doctrine/Connection/Dbal3Connection.php',
            'packages/EasySwoole/src/Doctrine/Connection/DbalConnection.php',
            'packages/EasySwoole/src/Doctrine/Driver/Dbal3Driver.php',
            'packages/EasySwoole/src/Doctrine/Driver/DbalDriver.php',
            'packages/EasySwoole/src/Doctrine/Statement/Dbal3Statement.php',
            'packages/EasySwoole/src/Doctrine/Statement/DbalStatement.php',
            'packages/EasyAsync/tests/Stub/Connection/BrokenConnection.php',
        ],
        ArrayToFirstClassCallableRector::class => [
            'packages/EasyBatch/tests/Stub/Kernel/KernelStub.php',
            'packages/EasyLock/bundle/CompilerPass/RegisterLockStoreServiceCompilerPass.php',
            'packages/EasyPagination/tests/Stub/Kernel/KernelStub.php',
        ],
        ClassPropertyAssignToConstructorPromotionRector::class => [
            'packages/*/ApiResource/*',
            'packages/*/Entity/*',
        ],
        ClosureDelegatingCallToFirstClassCallableRector::class => [
            // The closure narrows $entityClass to class-string for the callable(string, string, string) shape
            'packages/EasyEncryption/tests/Unit/src/Encryptable/Encryptable/EncryptableTraitEncryptableTest.php',
        ],
        ClosureToArrowFunctionRector::class => [
            'packages/EasyEncryption/src/Encryptable/Encryptor/ObjectEncryptor.php',
            'packages/EasyEncryption/tests/Unit/src/Encryptable/Encryptable/EncryptableTraitEncryptableTest.php',
        ],
        ReadOnlyPropertyRector::class => [
            'packages/EasyDoctrine/src/EntityEvent/EntityManager/WithEventsEntityManager.php',
        ],
        RemoveExtraParametersRector::class => [
            // @todo Remove when Doctrine DBAL 3 support is dropped
            'packages/EasySwoole/src/Doctrine/Factory/CoroutineConnectionDbal3Factory.php',
            // @todo Remove after drop Symfony 7 support
            'packages/EasyTest/src/Common/Trait/MessengerAssertionsTrait.php',
            'packages/EasyTest/tests/Unit/src/Messenger/Factory/InMemoryPersistentTransportFactoryTest.php',
        ],
        StringClassNameToClassConstantRector::class => [
            // @todo Remove when Doctrine DBAL 3 support is dropped
            'packages/EasyBatch/src/Doctrine/Repository/BatchRepository.php',
            'packages/EasyDoctrine/tests/Unit/AbstractUnitTestCase.php',
            'packages/EasyPagination/src/Paginator/DoctrineCommonPaginatorTrait.php',
            'packages/EasyPagination/tests/Unit/src/Paginator/DoctrineDbalLengthAwarePaginatorTest.php',
            // @todo Remove when Doctrine DBAL 3 and DBAL 4.4 support is dropped
            'packages/EasyWebhook/src/Doctrine/Provider/DoctrineDbalStatementProvider.php',
            'packages/EasyWebhook/tests/Unit/src/Doctrine/Provider/DoctrineDbalStatementProviderTest.php',
            'packages/EasyWebhook/tests/Unit/src/Doctrine/Store/AbstractDoctrineDbalStoreTestCase.php',
        ],
        'packages/*/tests/*/config/*',
        'packages/*/var/*',
        'packages/*/vendor/*',
    ])
    ->withRules([
        DataProviderSeeAnnotationRector::class,
    ])
    ->withConfiguredRule(SingleLineCommentRector::class, [[]]);
