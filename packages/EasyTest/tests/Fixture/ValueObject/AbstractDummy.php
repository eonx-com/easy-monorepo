<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\ValueObject;

abstract class AbstractDummy
{
    private string $parentProperty = 'some-parent-value';

    public function getParentProperty(): string
    {
        return $this->parentProperty;
    }
}
