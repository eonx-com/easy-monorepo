<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\App\Processor;

use Monolog\Attribute\AsMonologProcessor;
use Monolog\LogRecord;

#[AsMonologProcessor(priority: -100)]
final class SomeExtraProcessor
{
    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(extra: ['some-key' => 'some-value']);
    }
}
