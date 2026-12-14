<?php
declare(strict_types=1);

namespace EonX\EasyLogging\MonologHandler;

use Bugsnag\Client;
use Bugsnag\Report;
use Closure;
use EonX\EasyLogging\Resolver\BugsnagSeverityResolverInterface;
use Monolog\Formatter\FormatterInterface;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;

final class BugsnagMonologHandler extends AbstractProcessingHandler
{
    private bool $isResolvingBugsnagClient = false;

    private ?Client $resolvedBugsnagClient = null;

    /**
     * @param (\Closure(): \Bugsnag\Client)|\Bugsnag\Client $bugsnagClient
     *
     * @inheritdoc
     */
    public function __construct(
        private readonly BugsnagSeverityResolverInterface $bugsnagSeverityResolver,
        // A closure, so that a client dependency that needs a logger does not build a second client
        #[AutowireServiceClosure(Client::class)]
        private readonly Closure|Client $bugsnagClient,
        int|string|Level|null $level = null,
        ?bool $bubble = null,
    ) {
        parent::__construct($level ?? Level::Warning, $bubble ?? true);
    }

    protected function getDefaultFormatter(): FormatterInterface
    {
        return new LineFormatter('[%datetime%] %channel%.%level_name%: %message%');
    }

    protected function write(LogRecord $record): void
    {
        if (
            isset($record->context['exception_reported_by_error_handler'])
            && $record->context['exception_reported_by_error_handler'] === true
        ) {
            return;
        }

        // Written while the client is being built (by its factory or configurators): reporting it would build it again
        if ($this->isResolvingBugsnagClient) {
            return;
        }

        $severity = $this->bugsnagSeverityResolver->resolve($record->level);
        $name = $record->message;
        /** @var scalar $message */
        $message = $record->formatted;
        $this->getBugsnagClient()
            ->notifyError(
                $name,
                (string) $message,
                static function (Report $report) use ($record, $severity): void {
                    $report->setSeverity($severity->value);
                    $report->setMetaData(['context' => $record->context, 'extra' => $record->extra]);
                }
            );
    }

    private function getBugsnagClient(): Client
    {
        if ($this->bugsnagClient instanceof Client) {
            return $this->bugsnagClient;
        }

        if ($this->resolvedBugsnagClient === null) {
            $this->isResolvingBugsnagClient = true;

            try {
                $this->resolvedBugsnagClient = ($this->bugsnagClient)();
            } finally {
                $this->isResolvingBugsnagClient = false;
            }
        }

        return $this->resolvedBugsnagClient;
    }
}
