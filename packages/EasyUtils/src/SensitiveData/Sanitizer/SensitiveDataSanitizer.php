<?php
declare(strict_types=1);

namespace EonX\EasyUtils\SensitiveData\Sanitizer;

use EonX\EasyUtils\Common\Helper\CollectorHelper;
use EonX\EasyUtils\SensitiveData\Hydrator\ObjectHydratorInterface;
use EonX\EasyUtils\SensitiveData\Transformer\ObjectTransformerInterface;

final readonly class SensitiveDataSanitizer implements SensitiveDataSanitizerInterface
{
    /**
     * Shortest card number, a shorter number is not passed to the string sanitizers
     */
    private const int CARD_NUMBER_MIN_DIGITS = 12;

    /**
     * Optional prefixes, removed in this order: "HTTP_" of a header in the server variables and "X-" of a header,
     * e.g. "x-api-key", "HTTP_API_KEY" and "HTTP_X_API_KEY" match the "api_key" key
     */
    private const array KEY_PREFIXES = ['http', 'x'];

    private const array KEY_SEPARATORS = [' ', '-', '_'];

    /**
     * Apache adds "REDIRECT_" to a server variable on each internal redirect, e.g. "REDIRECT_HTTP_AUTHORIZATION"
     */
    private const string REPEATED_KEY_PREFIX = 'redirect';

    /**
     * @var string[]
     */
    private array $keysToMask;

    /**
     * Length of the longest normalized key to mask, a longer suffix of a key can not match and is not looked up
     */
    private int $maxNormalizedKeyToMaskLength;

    /**
     * @var array<string, true>
     */
    private array $normalizedKeysToMask;

    /**
     * @var \EonX\EasyUtils\SensitiveData\Transformer\ObjectTransformerInterface[]
     */
    private array $objectTransformers;

    /**
     * @var array<string, true>
     */
    private array $separatorOnlyKeysToMask;

    /**
     * @var \EonX\EasyUtils\SensitiveData\Sanitizer\StringSanitizerInterface[]
     */
    private array $stringSanitizers;

    /**
     * @param string[] $keysToMask
     * @param string[] $defaultKeysToMask
     */
    public function __construct(
        array $keysToMask,
        private string $maskPattern,
        ?iterable $objectTransformers = null,
        ?iterable $stringSanitizers = null,
        array $defaultKeysToMask = [],
        bool $useDefaultKeysToMask = true,
    ) {
        if ($useDefaultKeysToMask) {
            $keysToMask = \array_unique(\array_merge($defaultKeysToMask, $keysToMask));
        }

        $this->keysToMask = \array_map(\mb_strtolower(...), $keysToMask);
        $maxNormalizedKeyToMaskLength = 0;
        $normalizedKeysToMask = [];
        $separatorOnlyKeysToMask = [];

        foreach ($this->keysToMask as $keyToMask) {
            $normalizedKeyToMask = self::normalizeKey($keyToMask);

            if ($normalizedKeyToMask === '') {
                $separatorOnlyKeysToMask[$keyToMask] = true;

                continue;
            }

            $maxNormalizedKeyToMaskLength = \max($maxNormalizedKeyToMaskLength, \strlen($normalizedKeyToMask));
            $normalizedKeysToMask[$normalizedKeyToMask] = true;
        }

        $this->maxNormalizedKeyToMaskLength = $maxNormalizedKeyToMaskLength;
        $this->normalizedKeysToMask = $normalizedKeysToMask;
        $this->separatorOnlyKeysToMask = $separatorOnlyKeysToMask;
        $this->objectTransformers = CollectorHelper::orderLowerPriorityFirstAsArray(
            CollectorHelper::filterByClass($objectTransformers ?? [], ObjectTransformerInterface::class)
        );
        $this->stringSanitizers = CollectorHelper::orderLowerPriorityFirstAsArray(
            CollectorHelper::filterByClass($stringSanitizers ?? [], StringSanitizerInterface::class)
        );
    }

    public function sanitize(mixed $data): mixed
    {
        if (\is_array($data)) {
            return $this->sanitizeArray($data);
        }

        if (\is_object($data)) {
            return $this->sanitizeObject($data);
        }

        if (\is_string($data)) {
            $decodedJson = \json_decode(
                json: $data,
                associative: true,
                flags: \JSON_BIGINT_AS_STRING
            );

            if (\is_array($decodedJson)) {
                return \json_encode(
                    $this->sanitizeArray($decodedJson),
                    \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE
                );
            }

            $decodedJson = \json_decode(
                json: \stripslashes($data),
                associative: true,
                flags: \JSON_BIGINT_AS_STRING
            );

            if (\is_array($decodedJson)) {
                return \json_encode(
                    $this->sanitizeArray($decodedJson),
                    \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE
                );
            }

            // The string is not JSON as a whole (e.g. a log message or exception text). Mask
            // secrets inside any JSON object/array embedded in it, then run the value-based
            // string sanitizers over the result
            return $this->sanitizeString($this->sanitizeEmbeddedJson($data));
        }

        if (\is_int($data) || \is_float($data)) {
            return $this->sanitizeNumber($data);
        }

        return $data;
    }

    private static function normalizeKey(string $key): string
    {
        return \str_replace(self::KEY_SEPARATORS, '', \mb_strtolower($key));
    }

    /**
     * Prefixes are walked by offset and a suffix is built only when it is short enough to match, so the check stays
     * linear for a long attacker-controlled key such as "redirectredirect..."
     */
    private function isKeyToMask(string $key): bool
    {
        $normalizedKey = self::normalizeKey($key);

        if ($normalizedKey === '') {
            return isset($this->separatorOnlyKeysToMask[\mb_strtolower($key)]);
        }

        if ($this->isNormalizedKeySuffixToMask($normalizedKey, 0)) {
            return true;
        }

        $offset = 0;
        $repeatedKeyPrefixLength = \strlen(self::REPEATED_KEY_PREFIX);

        while (\substr_compare($normalizedKey, self::REPEATED_KEY_PREFIX, $offset, $repeatedKeyPrefixLength) === 0) {
            $offset += $repeatedKeyPrefixLength;

            if ($this->isNormalizedKeySuffixToMask($normalizedKey, $offset)) {
                return true;
            }
        }

        foreach (self::KEY_PREFIXES as $prefix) {
            if (\substr_compare($normalizedKey, $prefix, $offset, \strlen($prefix)) !== 0) {
                continue;
            }

            $offset += \strlen($prefix);

            if ($this->isNormalizedKeySuffixToMask($normalizedKey, $offset)) {
                return true;
            }
        }

        return false;
    }

    private function isNormalizedKeySuffixToMask(string $normalizedKey, int $offset): bool
    {
        if (\strlen($normalizedKey) - $offset > $this->maxNormalizedKeyToMaskLength) {
            return false;
        }

        return isset($this->normalizedKeysToMask[\substr($normalizedKey, $offset)]);
    }

    private function sanitizeArray(array $data): array
    {
        foreach ($data as $key => $value) {
            $data[$key] = $this->isKeyToMask((string) $key)
                ? $this->maskPattern
                : $this->sanitize($value);
        }

        return $data;
    }

    /**
     * Masks sensitive keys inside every self-contained JSON object/array embedded in the string,
     * leaving the surrounding text untouched. Fragments are decoded with a real JSON parser (not
     * a regex), sanitized through {@see sanitizeArray()} and re-encoded in place
     */
    private function sanitizeEmbeddedJson(string $string): string
    {
        // Nothing to scan when there is no JSON object/array opener — avoids walking the whole
        // string for typical log lines
        if (\strpbrk($string, '{[') === false) {
            return $string;
        }

        $length = \strlen($string);
        $result = '';
        // Start index of the current top-level {...}/[...] span, or null while in surrounding text
        $spanStart = null;
        $depth = 0;
        $inString = false;

        // Single left-to-right pass: surrounding text is copied verbatim; a span is tracked with a
        // depth counter (string/escape aware) and handled once when it closes. This stays linear
        // even for pathological input (e.g. many unmatched "{" in a truncated payload)
        for ($index = 0; $index < $length; $index++) {
            $char = $string[$index];

            if ($spanStart === null) {
                if ($char === '{' || $char === '[') {
                    $spanStart = $index;
                    $depth = 1;
                    $inString = false;

                    continue;
                }

                $result .= $char;

                continue;
            }

            if ($inString) {
                if ($char === '\\') {
                    $index++;

                    continue;
                }

                if ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;

                continue;
            }

            if ($char === '{' || $char === '[') {
                $depth++;

                continue;
            }

            if ($char === '}' || $char === ']') {
                $depth--;

                if ($depth === 0) {
                    $result .= $this->sanitizeJsonFragment(
                        \substr($string, $spanStart, $index - $spanStart + 1)
                    );
                    $spanStart = null;
                }
            }
        }

        // An opener with no matching close (e.g. truncated JSON) — append the rest verbatim
        if ($spanStart !== null) {
            $result .= \substr($string, $spanStart);
        }

        return $result;
    }

    /**
     * Masks sensitive keys inside a single self-contained JSON fragment. Re-encodes only when
     * something was actually masked, so a valid-but-innocent fragment is kept byte-for-byte and a
     * balanced-but-invalid one (not real JSON) is returned unchanged
     */
    private function sanitizeJsonFragment(string $fragment): string
    {
        $decoded = \json_decode($fragment, true, 512, \JSON_BIGINT_AS_STRING);

        if (\is_array($decoded) === false) {
            return $fragment;
        }

        $sanitized = $this->sanitizeArray($decoded);

        return $sanitized === $decoded
            ? $fragment
            : \json_encode(
                $sanitized,
                \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE
            );
    }

    /**
     * A card number stored as a number (e.g. a JSON number) is not seen by the string sanitizers, so its digits are
     * sanitized as a string. The number is returned unchanged when nothing is masked
     *
     * @template TNumber of int|float
     *
     * @param TNumber $number
     *
     * @return TNumber|string
     */
    private function sanitizeNumber(int|float $number): int|float|string
    {
        $digits = match (true) {
            \is_int($number) => (string) $number,
            \is_finite($number) && \floor($number) === $number => \sprintf('%.0f', $number),
            default => null,
        };

        if ($digits === null || \strlen(\ltrim($digits, '-')) < self::CARD_NUMBER_MIN_DIGITS) {
            return $number;
        }

        $sanitizedDigits = $this->sanitizeString($digits);

        return $sanitizedDigits === $digits ? $number : $sanitizedDigits;
    }

    /**
     * @template T of object
     *
     * @param T $object
     *
     * @return array|T
     */
    private function sanitizeObject(object $object): array|object
    {
        foreach ($this->objectTransformers as $objectTransformer) {
            if ($objectTransformer->supports($object)) {
                $sanitizedData = $this->sanitizeArray($objectTransformer->transform($object));

                return $objectTransformer instanceof ObjectHydratorInterface
                    ? $objectTransformer->hydrate($object, $sanitizedData)
                    : $sanitizedData;
            }
        }

        return $object;
    }

    private function sanitizeString(string $string): string
    {
        foreach ($this->stringSanitizers as $stringSanitizer) {
            $string = $stringSanitizer->sanitizeString($string, $this->maskPattern, $this->keysToMask);
        }

        return $string;
    }
}
