<?php
declare(strict_types=1);

namespace EonX\EasyRequestResponseLogging\Tests\Application\Bundle;

use EonX\EasyRequestResponseLogging\Bundle\Enum\ConfigParam;
use EonX\EasyRequestResponseLogging\Common\Subscriber\RequestResponseLoggingSubscriber;
use EonX\EasyRequestResponseLogging\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;

final class EasyRequestResponseLoggingBundleTest extends AbstractApplicationTestCase
{
    /**
     * @see testBootKernelThrowsExceptionWhenMaxSizeIsNegative
     */
    public static function provideNegativeMaxSizes(): iterable
    {
        yield 'max body size' => ['test_negative_max_body_size', 'max_body_size'];

        yield 'max raw body size' => ['test_negative_max_raw_body_size', 'max_raw_body_size'];
    }

    public function testBootKernelThrowsExceptionWhenEasyRequestIdBundleIsNotEnabled(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('EasyRequestIdBundle is not enabled.');

        self::bootKernel([
            'environment' => 'test_easy_request_id_disabled',
        ]);
    }

    #[DataProvider('provideNegativeMaxSizes')]
    public function testBootKernelThrowsExceptionWhenMaxSizeIsNegative(string $environment, string $option): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf(
            'The value -1 is too small for path "easy_request_response_logging.%s". Should be greater than or equal'
            . ' to 0',
            $option
        ));

        self::bootKernel([
            'environment' => $environment,
        ]);
    }

    public function testBootKernelThrowsExceptionWhenSensitiveDataSanitizerIsDisabled(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SensitiveDataSanitizerInterface" but no such service exists');

        self::bootKernel([
            'environment' => 'test_sanitizer_disabled',
        ]);
    }

    public function testDefaultConfig(): void
    {
        self::bootKernel([
            'environment' => 'test_default_config',
        ]);

        $container = self::getContainer();
        self::assertSame(['/ping'], $container->getParameter(ConfigParam::DoNotLogPaths->value));
        self::assertTrue($container->getParameter(ConfigParam::LogRequestBody->value));
        self::assertTrue($container->getParameter(ConfigParam::LogResponseBody->value));
        self::assertSame(32768, $container->getParameter(ConfigParam::MaxBodySize->value));
        self::assertSame(1048576, $container->getParameter(ConfigParam::MaxRawBodySize->value));
    }

    public function testSubscriberIsNotRegisteredByDefault(): void
    {
        self::bootKernel([
            'environment' => 'test_disabled',
        ]);

        self::assertFalse(self::getContainer()->has(RequestResponseLoggingSubscriber::class));
    }

    public function testSubscriberIsRegisteredWhenEnabled(): void
    {
        self::bootKernel();

        self::assertTrue(self::getContainer()->has(RequestResponseLoggingSubscriber::class));
    }
}
