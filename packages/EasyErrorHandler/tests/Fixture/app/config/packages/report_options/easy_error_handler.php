<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_error_handler' => [
        'report_retryable_exception_attempts' => true,
        'skip_reported_exceptions' => true,
    ],
]);
