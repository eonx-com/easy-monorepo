<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Bundle;

use EonX\EasyUtils\SensitiveData\Sanitizer\SensitiveDataSanitizerInterface;
use EonX\EasyUtils\Tests\Stub\Kernel\KernelTrait;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class EasyUtilsBundleTest extends AbstractUnitTestCase
{
    use KernelTrait;

    /**
     * @see testSensitiveDataKeysToMask
     */
    public static function provideSensitiveDataKeysToMaskData(): iterable
    {
        yield 'with default keys' => [
            'sensitive_data_with_default_keys.php',
            ['custom' => '*REDACTED*', 'password' => '*REDACTED*'],
        ];

        yield 'without default keys' => [
            'sensitive_data_without_default_keys.php',
            ['custom' => '*REDACTED*', 'password' => 'secret'],
        ];

        yield 'without default keys from env var' => [
            'sensitive_data_without_default_keys_from_env.php',
            ['custom' => '*REDACTED*', 'password' => 'secret'],
        ];
    }

    #[DataProvider('provideSensitiveDataKeysToMaskData')]
    public function testSensitiveDataKeysToMask(string $configFile, array $expectedData): void
    {
        $sanitizer = $this->getKernel([__DIR__ . '/../../Fixture/config/' . $configFile])
            ->getContainer()
            ->get(SensitiveDataSanitizerInterface::class);

        $result = $sanitizer->sanitize(['custom' => 'value', 'password' => 'secret']);

        self::assertSame($expectedData, $result);
    }
}
