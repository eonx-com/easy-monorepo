<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\Common\Entity;

use EonX\EasyActivity\Common\Entity\Actor;
use EonX\EasyActivity\Tests\Fixture\App\Enum\ActorTypeCode;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;
use InvalidArgumentException;

final class ActorTest extends AbstractUnitTestCase
{
    public function testConstructThrowsExceptionWhenTypeIsIntBackedEnum(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(\sprintf(
            'The backed case of the "%s" backed enum has to be a string.',
            ActorTypeCode::class
        ));

        new Actor(ActorTypeCode::System);
    }
}
