<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Fixture\App\Recorder;

final class MessageRecorder
{
    /**
     * @var string[]
     */
    private array $values = [];

    public function countRecords(string $value): int
    {
        return \count(\array_keys($this->values, $value, true));
    }

    /**
     * @return string[]
     */
    public function getValues(): array
    {
        return $this->values;
    }

    public function record(string $value): void
    {
        $this->values[] = $value;
    }
}
