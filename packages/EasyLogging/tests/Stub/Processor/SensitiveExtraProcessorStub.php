<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Stub\Processor;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

final class SensitiveExtraProcessorStub implements ProcessorInterface
{
    public function __invoke(LogRecord $record): LogRecord
    {
        $record->extra['password'] = 'some-extra-secret';

        return $record;
    }
}
