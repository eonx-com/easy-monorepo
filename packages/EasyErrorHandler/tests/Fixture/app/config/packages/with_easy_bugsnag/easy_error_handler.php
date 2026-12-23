<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use DomainException;
use LengthException;
use Monolog\Level;
use OverflowException;

return App::config([
    'easy_error_handler' => [
        'bugsnag' => [
            'enabled' => true,
            'handled_exceptions' => [LengthException::class],
            'ignored_exceptions' => [DomainException::class, OverflowException::class],
            'threshold' => Level::Info,
        ],
        'translate_internal_error_messages' => [
            'enabled' => true,
            'locale' => 'fr',
        ],
    ],
]);
