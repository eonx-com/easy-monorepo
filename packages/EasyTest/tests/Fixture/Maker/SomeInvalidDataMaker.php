<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\Maker;

use EonX\EasyTest\InvalidData\Maker\InvalidDataMaker;

final class SomeInvalidDataMaker extends InvalidDataMaker
{
    public function yieldTranslatedMessage(string $messageKey, ?array $params = null, ?int $plural = null): iterable
    {
        yield from $this->create(
            $this->property . ' is invalid',
            'some-value',
            $this->translateMessage($messageKey, $params, $plural)
        );
    }

    public function yieldValue(mixed $value): iterable
    {
        yield from $this->create($this->property . ' is invalid', $value, 'some-message');
    }

    public function yieldValueWithRelatedProperty(string $relatedProperty, string $relatedPropertyValue): iterable
    {
        $this->relatedProperty = $relatedProperty;
        $this->relatedPropertyValue = $relatedPropertyValue;

        yield from $this->yieldValue('some-value');
    }
}
