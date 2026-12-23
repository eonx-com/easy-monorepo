<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\Common\Resolver;

use EonX\EasyActivity\Common\Enum\ActivityAction;
use EonX\EasyActivity\Common\Resolver\ActivitySubjectDataResolverInterface;
use EonX\EasyActivity\Common\Resolver\DefaultActivitySubjectDataResolver;
use EonX\EasyActivity\Tests\Fixture\App\Entity\ActivityLogEntity;
use EonX\EasyActivity\Tests\Stub\Serializer\ContextActivitySubjectDataSerializerStub;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;

final class DefaultActivitySubjectDataResolverTest extends AbstractUnitTestCase
{
    public function testResolvePassesDeprecatedContextKeysToSerializer(): void
    {
        $sut = new DefaultActivitySubjectDataResolver(new ContextActivitySubjectDataSerializerStub());

        $result = $sut->resolve(
            ActivityAction::Update,
            new ActivityLogEntity('some-subject-id', 'some-subject-type', []),
            ['field' => ['old', 'new']]
        );

        self::assertNotNull($result);
        self::assertSame('{"easy_activity_subject_data_serialization":true}', $result->getSubjectData());
        self::assertSame('{"easy_activity_subject_old_data_serialization":true}', $result->getSubjectOldData());
    }

    public function testResolveReturnsDataAndOldDataForCustomAction(): void
    {
        $sut = self::getService(ActivitySubjectDataResolverInterface::class);

        $result = $sut->resolve(
            'publish',
            new ActivityLogEntity('some-subject-id', 'some-subject-type', []),
            ['field' => ['old', 'new']]
        );

        self::assertNotNull($result);
        self::assertSame('{"field":"new"}', $result->getSubjectData());
        self::assertSame('{"field":"old"}', $result->getSubjectOldData());
    }
}
