<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Fixture\StreamWrapper;

use RuntimeException;

trait PatchedSourceStreamWrapperTrait
{
    /**
     * @var array<string, string>
     */
    private static array $replacements = [];

    private int $position = 0;

    private string $source = '';

    public function getStatistics(): array
    {
        return [
            'size' => \strlen($this->source),
        ];
    }

    public function isEndOfFile(): bool
    {
        return $this->position >= \strlen($this->source);
    }

    public function open(string $path): bool
    {
        \stream_wrapper_restore('file');

        $this->source = (string) \file_get_contents($path);

        foreach (self::$replacements as $search => $replacement) {
            if (\str_contains($this->source, $search) === false) {
                throw new RuntimeException(\sprintf('"%s" is not found in "%s".', $search, $path));
            }

            $this->source = \str_replace($search, $replacement, $this->source);
        }

        return true;
    }

    public function read(int $length): string
    {
        $chunk = \substr($this->source, $this->position, $length);
        $this->position += \strlen($chunk);

        return $chunk;
    }

    public function setOption(): bool
    {
        return false;
    }
}
