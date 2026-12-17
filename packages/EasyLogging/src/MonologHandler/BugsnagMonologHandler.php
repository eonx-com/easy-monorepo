<?php
declare(strict_types=1);

namespace EonX\EasyLogging\MonologHandler;

use Bugsnag\Client;
use Bugsnag\Report;
use EonX\EasyLogging\Resolver\BugsnagSeverityResolverInterface;
use Monolog\Formatter\FormatterInterface;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Symfony\Component\DependencyInjection\Attribute\Lazy;

final class BugsnagMonologHandler extends AbstractProcessingHandler
{
    /**
     * @inheritdoc
     */
    public function __construct(
        private readonly BugsnagSeverityResolverInterface $bugsnagSeverityResolver,
        #[Lazy]
        private readonly Client $bugsnagClient,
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

        $severity = $this->bugsnagSeverityResolver->resolve($record->level);
        $name = $record->message;
        /** @var scalar $message */
        $message = $record->formatted;
        $this->bugsnagClient
            ->notifyError(
                $name,
                (string) $message,
                static function (Report $report) use ($record, $severity): void {
                    $report->setSeverity($severity->value);
                    $report->setMetaData(['context' => $record->context, 'extra' => $record->extra]);
                }
            );
    }
}
