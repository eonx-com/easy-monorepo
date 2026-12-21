<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Bundle\Enum;

enum ConfigServiceId: string
{
    case BugsnagMonologHandler = 'easy_logging.monolog_handler.bugsnag';

    case JsonFormatter = 'easy_logging.formatter.json';
}
