<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use DomainException;
use InvalidArgumentException;
use LengthException;

return App::config([
    'easy_error_handler' => [
        'ignored_exceptions' => [DomainException::class],
        'logger' => [
            'exception_log_levels' => [
                InvalidArgumentException::class => 200,
            ],
            'ignored_exceptions' => [LengthException::class],
        ],
    ],
]);
