<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyLogging\Tests\Stub\Kernel\KernelStub;
use EonX\EasyLogging\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\DependencyInjection\Exception\LogicException;

final class ValidateSensitiveDataSanitizerCompilerPassTest extends AbstractUnitTestCase
{
    public function testItThrowsExceptionWhenSanitizerIsDisabledInEasyUtils(): void
    {
        $kernel = new KernelStub(
            configs: [__DIR__ . '/../../../Fixture/config/easy_utils_sensitive_data_sanitizer_disabled.php'],
            environment: 'test_easy_utils_sensitive_data_sanitizer_disabled'
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            'requires the eonx-com/easy-utils bundle to be registered and its sensitive data sanitizer not to be '
            . 'disabled'
        );

        $kernel->boot();
    }
}
