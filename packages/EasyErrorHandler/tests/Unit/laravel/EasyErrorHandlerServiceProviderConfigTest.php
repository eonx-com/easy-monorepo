<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Laravel;

use Bugsnag\Client;
use EonX\EasyBugsnag\Bundle\Enum\ConfigTag as EasyBugsnagConfigTag;
use EonX\EasyErrorHandler\Bugsnag\Configurator\ErrorDetailsClientConfigurator;
use EonX\EasyErrorHandler\Bugsnag\Configurator\SeverityClientConfigurator;
use EonX\EasyErrorHandler\Bugsnag\Configurator\UnhandledClientConfigurator;
use EonX\EasyErrorHandler\Bundle\Enum\ConfigTag;
use EonX\EasyErrorHandler\Common\Driver\IpAddressVerboseStrategyDriver;
use EonX\EasyErrorHandler\Common\Exception\RetryableException;
use EonX\EasyErrorHandler\Laravel\EasyErrorHandlerServiceProvider;
use EonX\EasyErrorHandler\Tests\Fixture\Autoloader\NamespaceHidingAutoloader;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use EonX\EasyErrorHandler\Tests\Stub\Ignorer\BugsnagExceptionIgnorerStub;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Entity\WebhookResult;
use EonX\EasyWebhook\Common\Event\FinalFailedWebhookEvent;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use LengthException;
use Monolog\Level;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use UnderflowException;

final class EasyErrorHandlerServiceProviderConfigTest extends AbstractLaravelTestCase
{
    public function testBugsnagCustomIgnorer(): void
    {
        $app = $this->getApplication();
        $app->tag(BugsnagExceptionIgnorerStub::class, [ConfigTag::BugsnagExceptionIgnorer->value]);
        $sut = $app->make(ExceptionHandler::class);

        $sut->report(new UnderflowException('Some ignored message'));
        $sut->report(new RuntimeException('Some message'));

        self::assertSame(
            [RuntimeException::class],
            \array_map(
                static fn(array $report): string => $report['exceptions'][0]['errorClass'],
                $this->getBugsnagReports()
            )
        );
    }

    public function testBugsnagIgnoredExceptions(): void
    {
        $sut = $this->getApplication([
            'easy-error-handler' => [
                'bugsnag' => [
                    'enabled' => true,
                    'ignored_exceptions' => [LengthException::class],
                ],
            ],
        ])->make(ExceptionHandler::class);

        $sut->report(new LengthException('Some message'));

        self::assertSame([], $this->getBugsnagReports());
        self::assertCount(1, $this->getLogger()->getErrorHandlerRecords());
    }

    #[TestWith([Level::Critical, 0])]
    #[TestWith([Level::Info, 1])]
    #[TestWith([Level::Warning, 1])]
    public function testBugsnagThresholdLimitsReports(Level $threshold, int $expectedReports): void
    {
        $sut = $this->getApplication([
            'easy-error-handler' => [
                'bugsnag' => [
                    'enabled' => true,
                    'ignored_exceptions' => [],
                    'threshold' => $threshold,
                ],
            ],
        ])->make(ExceptionHandler::class);

        $sut->report(new BaseExceptionStub('Some message')->setWarningLogLevel());

        self::assertCount($expectedReports, $this->getBugsnagReports());
    }

    public function testClientConfiguratorsAreTagged(): void
    {
        $app = $this->getApplication();

        $configurators = \iterator_to_array($app->tagged(EasyBugsnagConfigTag::ClientConfigurator->value));

        $classes = \array_map(static fn(object $configurator): string => $configurator::class, $configurators);
        self::assertContains(ErrorDetailsClientConfigurator::class, $classes);
        self::assertContains(SeverityClientConfigurator::class, $classes);
    }

    public function testConfigIsPublished(): void
    {
        $app = $this->getApplication();

        $paths = EasyErrorHandlerServiceProvider::pathsToPublish(EasyErrorHandlerServiceProvider::class);

        self::assertSame([$app->basePath('config/easy-error-handler.php')], \array_values($paths));
        self::assertFileEquals(
            __DIR__ . '/../../../laravel/config/easy-error-handler.php',
            (string) \array_key_first($paths)
        );
    }

    public function testLoggerExceptionLogLevels(): void
    {
        $sut = $this->getApplication([
            'easy-error-handler' => [
                'logger' => [
                    'exception_log_levels' => [LengthException::class => Level::Warning->value],
                ],
            ],
        ])->make(ExceptionHandler::class);

        $sut->report(new LengthException('Some message'));

        self::assertSame(['warning'], \array_column($this->getLogger()->getErrorHandlerRecords(), 'level'));
    }

    public function testLoggerIgnoredExceptions(): void
    {
        $sut = $this->getApplication([
            'easy-error-handler' => [
                'logger' => [
                    'ignored_exceptions' => [LengthException::class],
                ],
            ],
        ])->make(ExceptionHandler::class);

        $sut->report(new LengthException('Some message'));

        self::assertSame([], $this->getLogger()->getErrorHandlerRecords());
        self::assertCount(1, $this->getBugsnagReports());
    }

    #[TestWith([false, 0])]
    #[TestWith([true, 1])]
    public function testReportRetryableExceptionAttempts(bool $isEnabled, int $expectedReports): void
    {
        $sut = $this->getApplication([
            'easy-error-handler' => [
                'report_retryable_exception_attempts' => $isEnabled,
            ],
        ])->make(ExceptionHandler::class);

        $sut->report(RetryableException::fromThrowable(new RuntimeException('Some message'), true));

        self::assertCount($expectedReports, $this->getLogger()->getErrorHandlerRecords());
    }

    public function testSkipReportedExceptions(): void
    {
        $throwable = new RuntimeException('Some message');
        $sut = $this->getApplication([
            'easy-error-handler' => [
                'skip_reported_exceptions' => true,
            ],
        ])->make(ExceptionHandler::class);

        $sut->report($throwable);
        $sut->report($throwable);

        self::assertCount(1, $this->getLogger()->getErrorHandlerRecords());
    }

    public function testTranslateInternalErrorMessages(): void
    {
        $app = $this->getApplication([
            'easy-error-handler' => [
                'translate_internal_error_messages' => [
                    'enabled' => true,
                    'locale' => 'fr',
                ],
            ],
        ]);
        /** @var \Illuminate\Translation\Translator $translator */
        $translator = $app->make('translator');
        $translator->addLines(['some.exception_message' => 'Un message interne avec :param'], 'fr');

        $app->make(ExceptionHandler::class)
            ->report(new BaseExceptionStub('some.exception_message')->setMessageParams(['param' => 'some-param']));

        self::assertSame(
            ['Un message interne avec some-param'],
            \array_column($this->getLogger()->getErrorHandlerRecords(), 'message')
        );
    }

    public function testUnhandledClientConfiguratorUsesHandledExceptionsFromConfig(): void
    {
        $app = $this->getApplication([
            'easy-error-handler' => [
                'bugsnag' => [
                    'enabled' => true,
                    'handled_exceptions' => [LengthException::class],
                ],
            ],
        ]);
        $client = $app->make(Client::class);
        $app->make(UnhandledClientConfigurator::class)
            ->configure($client);

        $client->notifyException(new LengthException('Some message'));
        $client->notifyException(new RuntimeException('Some message'));

        self::assertSame([false, true], \array_column($this->getBugsnagReports(), 'unhandled'));
    }

    #[TestWith(['10.0.0.1', true])]
    #[TestWith(['10.0.0.2', false])]
    public function testVerboseStrategyDriver(string $ipAddress, bool $expectedVerbose): void
    {
        $app = $this->getApplication();
        $app->instance(
            IpAddressVerboseStrategyDriver::class,
            new IpAddressVerboseStrategyDriver(['10.0.0.1'])
        );
        $app->tag(IpAddressVerboseStrategyDriver::class, [ConfigTag::VerboseStrategyDriver->value]);

        $response = $app->make(ExceptionHandler::class)
            ->render(
                Request::create('/', server: ['REMOTE_ADDR' => $ipAddress]),
                new RuntimeException('Some message')
            );

        /** @var array $data */
        $data = \json_decode((string) $response->getContent(), true);
        self::assertSame($expectedVerbose, isset($data['custom_exception']));
    }

    #[RunInSeparateProcess]
    public function testWebhookListenerIsNotRegisteredWithoutEasyWebhookInstalled(): void
    {
        NamespaceHidingAutoloader::hide('EonX\\EasyWebhook\\');

        $app = $this->getApplication();

        self::assertFalse($app->make('events')->hasListeners(FinalFailedWebhookEvent::class));
    }

    public function testWebhookListenerReportsFinalFailedWebhook(): void
    {
        $throwable = new RuntimeException('Some webhook failure');
        $app = $this->getApplication();

        $app->make('events')
            ->dispatch(new FinalFailedWebhookEvent(new WebhookResult(new Webhook(), null, $throwable)));

        self::assertSame(
            ['Some webhook failure'],
            \array_column($this->getLogger()->getErrorHandlerRecords(), 'message')
        );
    }
}
