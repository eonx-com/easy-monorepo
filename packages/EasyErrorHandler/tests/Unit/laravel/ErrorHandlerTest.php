<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Laravel;

use EonX\EasyErrorHandler\Tests\Stub\Enum\ErrorCode;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use EonX\EasyErrorHandler\Tests\Stub\Exception\DummyExceptionInterface;
use EonX\EasyErrorHandler\Tests\Stub\Exception\ValidationExceptionStub;
use EonX\EasyErrorHandler\Tests\Unit\Bundle\TestRenderWithDefaultBuilderDataProvider;
use EonX\EasyUtils\Common\Enum\HttpStatusCode;
use Exception;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ErrorHandlerTest extends AbstractLaravelTestCase
{
    /**
     * @see testRenderForConsoleShowsValidationExceptionWithFailures
     */
    public static function provideValidationFailuresData(): iterable
    {
        yield 'One failure' => [
            'errors' => [
                'property' => ['Property must not be null'],
            ],
            'expectedOutput' => "Validation Failures:\nproperty - \"Property must not be null\"\n",
        ];

        yield 'Several failures' => [
            'errors' => [
                'some-field' => ['Some first violation', 'Some second violation'],
                'another-field' => ['Another violation'],
            ],
            'expectedOutput' => "Validation Failures:\n"
                . "some-field - \"Some first violation\"\n"
                . "some-field - \"Some second violation\"\n"
                . "another-field - \"Another violation\"\n",
        ];
    }

    public function testRenderForConsoleDoesNotShowTranslationIfItEqualsToOriginalMessage(): void
    {
        /** @var \Illuminate\Contracts\Debug\ExceptionHandler $handler */
        $handler = $this->getApplication()
            ->make(ExceptionHandler::class);
        $output = new BufferedOutput();

        $handler->renderForConsole($output, new Exception('test.message'));
        $result = $output->fetch();

        self::assertStringNotContainsString('Translated exception message', $result);
    }

    public function testRenderForConsoleShowsExceptionWithTranslation(): void
    {
        $message = 'Exception message.';
        $app = $this->getApplication();
        /** @var \Illuminate\Translation\Translator $translator */
        $translator = $app->make('translator');
        $translator->addLines([
            'test.message' => $message,
        ], $translator->getLocale());
        /** @var \Illuminate\Contracts\Debug\ExceptionHandler $handler */
        $handler = $app->make(ExceptionHandler::class);
        $output = new BufferedOutput();
        $expectedMessage = \sprintf('Translated exception message: %s', $message);

        $handler->renderForConsole($output, new BaseExceptionStub('test.message'));
        $result = $output->fetch();

        self::assertStringContainsString($expectedMessage, $result);
    }

    public function testRenderForConsoleShowsExceptionWithoutTranslation(): void
    {
        $message = 'Exception message.';
        /** @var \Illuminate\Contracts\Debug\ExceptionHandler $handler */
        $handler = $this->getApplication()
            ->make(ExceptionHandler::class);
        $output = new BufferedOutput();

        $handler->renderForConsole($output, new Exception($message));
        $result = $output->fetch();

        self::assertStringContainsString($message, $result);
        self::assertStringNotContainsString('Translated exception message', $result);
    }

    /**
     * @param non-empty-string $expectedOutput
     */
    #[DataProvider('provideValidationFailuresData')]
    public function testRenderForConsoleShowsValidationExceptionWithFailures(
        array $errors,
        string $expectedOutput,
    ): void {
        /** @var \Illuminate\Contracts\Debug\ExceptionHandler $handler */
        $handler = $this->getApplication()
            ->make(ExceptionHandler::class);
        $output = new BufferedOutput();
        $exception = new ValidationExceptionStub()
            ->setErrors($errors);

        $handler->renderForConsole($output, $exception);

        self::assertStringEndsWith($expectedOutput, $output->fetch());
    }

    public function testRenderForConsoleShowsValidationExceptionWithoutFailures(): void
    {
        /** @var \Illuminate\Contracts\Debug\ExceptionHandler $handler */
        $handler = $this->getApplication()
            ->make(ExceptionHandler::class);
        $output = new BufferedOutput();

        $handler->renderForConsole($output, new ValidationExceptionStub());
        $result = $output->fetch();

        self::assertStringContainsString('Validation Failures:', $result);
        self::assertStringContainsString('No validation errors in exception', $result);
    }

    #[DataProviderExternal(TestRenderWithDefaultBuilderDataProvider::class, 'provide')]
    public function testRenderWithDefaultBuilders(
        Request $request,
        Exception $exception,
        callable $assertResponse,
        ?array $translations = null,
    ): void {
        $app = $this->getApplication([
            'easy-error-handler' => [
                'exception_to_message' => [
                    NotFoundHttpException::class => 'exceptions.not_found',
                ],
                'exception_to_code' => [
                    NotFoundHttpException::class => ErrorCode::Code1,
                ],
            ],
        ]);
        /** @var \Illuminate\Contracts\Debug\ExceptionHandler $handler */
        $handler = $app->make(ExceptionHandler::class);

        /** @var \Illuminate\Translation\Translator $translator */
        $translator = $app->make('translator');
        $translator->addLines($this->prepareTranslations($translations), $translator->getLocale());

        $result = $handler->render($request, $exception);

        $assertResponse($result);
    }

    #[DataProviderExternal(TestRenderWithDefaultBuilderDataProvider::class, 'provideWithExtendedResponse')]
    public function testRenderWithDefaultBuildersAndExtendedResponse(
        Request $request,
        Exception $exception,
        callable $assertResponse,
        ?array $translations = null,
    ): void {
        $app = $this->getApplication([
            'easy-error-handler' => [
                'use_extended_response' => true,
                'exception_to_status_code' => [
                    DummyExceptionInterface::class => HttpStatusCode::InsufficientStorage,
                ],
            ],
        ]);
        /** @var \Illuminate\Contracts\Debug\ExceptionHandler $handler */
        $handler = $app->make(ExceptionHandler::class);

        /** @var \Illuminate\Translation\Translator $translator */
        $translator = $app->make('translator');
        $translator->addLines($this->prepareTranslations($translations), $translator->getLocale());

        $result = $handler->render($request, $exception);

        $assertResponse($result);
    }

    private function prepareTranslations(?array $translations = null): array
    {
        $result = [];
        foreach ($translations ?? [] as $key => $value) {
            $result[$key] = \str_replace('$', ':', (string) $value);
        }

        return $result;
    }
}
