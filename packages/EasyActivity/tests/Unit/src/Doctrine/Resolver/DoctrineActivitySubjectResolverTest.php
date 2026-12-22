<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\Doctrine\Resolver;

use EonX\EasyActivity\Common\Exception\UnableToResolveActivitySubjectException;
use EonX\EasyActivity\Common\Resolver\ActivitySubjectResolverInterface;
use EonX\EasyActivity\Tests\Fixture\App\Entity\Type;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;

final class DoctrineActivitySubjectResolverTest extends AbstractUnitTestCase
{
    /**
     * @see packages/EasyActivity/tests/Fixture/app/config/packages/subject_without_get_id
     */
    public function testResolveThrowsExceptionWhenSubjectDoesNotHaveGetIdMethod(): void
    {
        self::bootKernel(['environment' => 'subject_without_get_id']);
        $sut = self::getService(ActivitySubjectResolverInterface::class);
        $this->expectException(UnableToResolveActivitySubjectException::class);
        $this->expectExceptionMessage('Given object does not have getId() method.');

        $sut->resolve(new Type('description', 'title'));
    }
}
