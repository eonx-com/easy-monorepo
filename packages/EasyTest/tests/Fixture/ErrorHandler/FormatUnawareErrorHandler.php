<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\ErrorHandler;

use EonX\EasyErrorHandler\Common\Builder\ErrorResponseBuilderInterface;
use EonX\EasyErrorHandler\Common\Builder\StatusCodeErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\ErrorHandler\TraceableErrorHandlerInterface;
use EonX\EasyTest\Tests\Fixture\Reporter\InMemoryErrorReporter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class FormatUnawareErrorHandler implements TraceableErrorHandlerInterface
{
    private readonly ErrorResponseBuilderInterface $builder;

    /**
     * @var \Symfony\Component\HttpFoundation\Response[]
     */
    private array $renderedErrorResponses = [];

    private readonly InMemoryErrorReporter $reporter;

    public function __construct()
    {
        $this->builder = new StatusCodeErrorResponseBuilder();
        $this->reporter = new InMemoryErrorReporter();
    }

    /**
     * @return \EonX\EasyErrorHandler\Common\Builder\ErrorResponseBuilderInterface[]
     */
    public function getBuilders(): array
    {
        return [$this->builder];
    }

    /**
     * @return \Symfony\Component\HttpFoundation\Response[]
     */
    public function getRenderedErrorResponses(): array
    {
        return $this->renderedErrorResponses;
    }

    /**
     * @return \Throwable[]
     */
    public function getReportedErrors(): array
    {
        return $this->reporter->getReportedErrors();
    }

    /**
     * @return \EonX\EasyErrorHandler\Common\Reporter\ErrorReporterInterface[]
     */
    public function getReporters(): array
    {
        return [$this->reporter];
    }

    public function isVerbose(): bool
    {
        return true;
    }

    public function render(Request $request, Throwable $throwable): Response
    {
        $response = new Response(\sprintf('%s: %s', $request->getPathInfo(), $throwable->getMessage()));
        $this->renderedErrorResponses[] = $response;

        return $response;
    }

    public function report(Throwable $throwable): void
    {
        $this->reporter->report($throwable);
    }
}
