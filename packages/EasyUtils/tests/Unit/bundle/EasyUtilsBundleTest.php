<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Bundle;

use EonX\EasyUtils\Bundle\EasyUtilsBundle;
use EonX\EasyUtils\Bundle\Enum\ConfigParam;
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
            [...EasyUtilsBundle::SENSITIVE_DATA_DEFAULT_KEYS_TO_MASK, 'custom'],
        ];

        yield 'without default keys' => [
            'sensitive_data_without_default_keys.php',
            ['custom'],
        ];
    }

    #[DataProvider('provideSensitiveDataKeysToMaskData')]
    public function testSensitiveDataKeysToMask(string $configFile, array $expectedKeysToMask): void
    {
        $container = $this->getKernel([__DIR__ . '/../../Fixture/config/' . $configFile])->getContainer();

        $result = $container->getParameter(ConfigParam::SensitiveDataKeysToMask->value);

        self::assertSame($expectedKeysToMask, $result);
    }
}
