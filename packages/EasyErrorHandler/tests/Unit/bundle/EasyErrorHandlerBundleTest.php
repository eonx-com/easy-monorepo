<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Bundle;

use EonX\EasyErrorHandler\Bugsnag\Provider\BugsnagErrorReporterProvider;
use EonX\EasyErrorHandler\Bundle\EasyErrorHandlerBundle;
use EonX\EasyErrorHandler\Messenger\Listener\ServerlessWorkerMessageFailedListener;
use EonX\EasyErrorHandler\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyServerless\Event\ServerlessWorkerMessageFailedEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ConfigurationExtensionInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Exception\RequestExceptionInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

final class EasyErrorHandlerBundleTest extends AbstractUnitTestCase
{
    /**
     * @see testConfigThrowsExceptionOnInvalidValue
     */
    public static function provideInvalidConfigData(): iterable
    {
        yield 'Code is not int, string or backed enum' => [
            'config' => ['exception_to_code' => ['SomeException' => 1.5]],
            'expectedMessage' => 'Invalid configuration for path '
                . '"easy_error_handler.exception_to_code.SomeException"',
        ];

        yield 'Status code is not enum case' => [
            'config' => ['exception_to_status_code' => ['SomeException' => 404]],
            'expectedMessage' => 'The value 404 is not allowed for path '
                . '"easy_error_handler.exception_to_status_code.SomeException"',
        ];

        yield 'Threshold is not log level case' => [
            'config' => ['bugsnag' => ['threshold' => 'error']],
            'expectedMessage' => 'The value "error" is not allowed for path "easy_error_handler.bugsnag.threshold"',
        ];
    }

    public function testConfigDefaults(): void
    {
        $config = self::processConfig([]);

        self::assertEquals([
            'bugsnag' => [
                'enabled' => true,
                'handled_exceptions' => [],
                'ignored_exceptions' => [HttpExceptionInterface::class, RequestExceptionInterface::class],
                'threshold' => null,
            ],
            'error_codes_category_size' => 100,
            'error_codes_interface' => null,
            'exception_to_code' => [],
            'exception_to_message' => [
                AccessDeniedHttpException::class => 'exceptions.forbidden',
                BadRequestHttpException::class => 'exceptions.bad_request',
                ConflictHttpException::class => 'exceptions.conflict',
                NotFoundHttpException::class => 'exceptions.not_found',
                UnauthorizedHttpException::class => 'exceptions.unauthorized',
            ],
            'exception_to_status_code' => [],
            'ignored_exceptions' => [],
            'logger' => [
                'exception_log_levels' => [
                    HttpExceptionInterface::class => 100,
                    RequestExceptionInterface::class => 100,
                ],
                'ignored_exceptions' => [],
            ],
            'report_retryable_exception_attempts' => false,
            'response' => [
                'code' => 'code',
                'exception' => 'exception',
                'extended_exception_keys' => [
                    'class' => 'class',
                    'file' => 'file',
                    'line' => 'line',
                    'message' => 'message',
                    'trace' => 'trace',
                ],
                'message' => 'message',
                'sub_code' => 'sub_code',
                'time' => 'time',
                'violations' => 'violations',
            ],
            'skip_reported_exceptions' => false,
            'translate_internal_error_messages' => [
                'enabled' => false,
                'locale' => 'en',
            ],
            'translation_domain' => 'messages',
            'use_default_builders' => true,
            'use_default_reporters' => true,
            'verbose' => false,
        ], $config);
    }

    #[DataProvider('provideInvalidConfigData')]
    public function testConfigThrowsExceptionOnInvalidValue(array $config, string $expectedMessage): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($expectedMessage);

        self::processConfig($config);
    }

    public function testItRegistersServerlessWorkerMessageFailedListener(): void
    {
        $eventDispatcher = self::getService(EventDispatcherInterface::class);

        $listeners = $eventDispatcher->getListeners(ServerlessWorkerMessageFailedEvent::class);

        self::assertCount(1, $listeners);
        self::assertIsArray($listeners[0]);
        self::assertInstanceOf(ServerlessWorkerMessageFailedListener::class, $listeners[0][0]);
    }

    public function testItSucceedsWithEasyBugsnag(): void
    {
        self::bootKernel(['environment' => 'with_easy_bugsnag']);

        self::getService(BugsnagErrorReporterProvider::class);

        // @phpstan-ignore-next-line Make fake assert to mark test as used assertion
        self::assertTrue(true);
    }

    private static function processConfig(array $config): array
    {
        $extension = new EasyErrorHandlerBundle()
            ->getContainerExtension();
        self::assertInstanceOf(ConfigurationExtensionInterface::class, $extension);
        $configuration = $extension->getConfiguration([], new ContainerBuilder());
        self::assertNotNull($configuration);

        return new Processor()
            ->processConfiguration($configuration, [$config]);
    }
}
