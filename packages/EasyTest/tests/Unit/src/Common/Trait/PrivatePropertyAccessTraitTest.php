<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use EonX\EasyTest\Tests\Fixture\ValueObject\Dummy;
use LogicException;
use PHPUnit\Framework\TestCase;

final class PrivatePropertyAccessTraitTest extends TestCase
{
    use PrivatePropertyAccessTrait;

    public function testCallPrivateMethodPassesTheArguments(): void
    {
        $dummy = new Dummy();

        $result = $this->callPrivateMethod($dummy, 'append', '|', 'some-suffix');

        self::assertSame('some-value|some-suffix', $result);
    }

    public function testGetPrivatePropertyValueFailsWhenThePropertyDoesNotExist(): void
    {
        $dummy = new Dummy();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The $unknownProperty property does not exist.');

        self::getPrivatePropertyValue($dummy, 'unknownProperty');
    }

    public function testGetPrivatePropertyValueReadsPropertiesOfTheClassAndItsParent(): void
    {
        $dummy = new Dummy();

        self::assertSame('some-value', self::getPrivatePropertyValue($dummy, 'property'));
        self::assertSame('some-parent-value', self::getPrivatePropertyValue($dummy, 'parentProperty'));
    }

    public function testSetPrivatePropertyValueChangesPropertiesOfTheClassAndItsParent(): void
    {
        $dummy = new Dummy();

        self::setPrivatePropertyValue($dummy, 'property', 'another-value');
        self::setPrivatePropertyValue($dummy, 'parentProperty', 'another-parent-value');

        self::assertSame('another-value', $dummy->getProperty());
        self::assertSame('another-parent-value', $dummy->getParentProperty());
    }
}
