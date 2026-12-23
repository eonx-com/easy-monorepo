<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\ValueObject;

final class Dummy extends AbstractDummy
{
    private string $property = 'some-value';

    public function getProperty(): string
    {
        return $this->append();
    }

    private function append(string ...$suffixes): string
    {
        return $this->property . \implode('', $suffixes);
    }
}
