<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Common\Trimmer;

final class RecursiveStringTrimmer implements StringTrimmerInterface
{
    private const string ENCODING = 'UTF-8';

    /**
     * @var string[]
     */
    private array $exceptKeys;

    public function trim(mixed $data, ?array $exceptKeys = null): mixed
    {
        $this->exceptKeys = $exceptKeys ?? [];

        if (\is_array($data)) {
            return $this->cleanArray($data);
        }

        return $this->transform($data, '');
    }

    private function cleanArray(array $data, ?string $keyPrefix = null): array
    {
        foreach ($data as $key => $value) {
            if (\is_array($value) === false) {
                $data[$key] = $this->transform($value, $keyPrefix . $key);

                continue;
            }

            if (\in_array($keyPrefix . $key, $this->exceptKeys, true) === false) {
                $data[$key] = $this->cleanArray($value, $keyPrefix . $key . '.');
            }
        }

        return $data;
    }

    private function transform(mixed $value, string $key): mixed
    {
        if (\in_array($key, $this->exceptKeys, true)) {
            return $value;
        }

        return \is_string($value) ? $this->trimString($value) : $value;
    }

    private function trimString(string $value): string
    {
        return \mb_check_encoding($value, self::ENCODING)
            ? \mb_trim($value, encoding: self::ENCODING)
            : \trim($value);
    }
}
