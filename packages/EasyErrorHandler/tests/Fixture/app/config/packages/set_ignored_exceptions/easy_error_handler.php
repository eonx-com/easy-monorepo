<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use DomainException;
use InvalidArgumentException;
use LengthException;
use OverflowException;

return App::config([
    'easy_error_handler' => [
        'ignored_exceptions' => [OverflowException::class, DomainException::class],
        'logger' => [
            'exception_log_levels' => [
                InvalidArgumentException::class => 200,
            ],
            'ignored_exceptions' => [OverflowException::class, LengthException::class],
        ],
    ],
]);
