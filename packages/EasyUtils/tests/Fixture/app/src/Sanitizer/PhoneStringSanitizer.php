<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Fixture\App\Sanitizer;

use EonX\EasyUtils\SensitiveData\Sanitizer\AbstractStringSanitizer;

final class PhoneStringSanitizer extends AbstractStringSanitizer
{
    public function sanitizeString(string $string, string $maskPattern, array $keysToMask): string
    {
        return \str_replace('555-0100', $maskPattern, $string);
    }
}
