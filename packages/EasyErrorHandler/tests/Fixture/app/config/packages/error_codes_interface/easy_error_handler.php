<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyErrorHandler\Tests\Stub\ErrorCode\ErrorCodeInterface;

return App::config([
    'easy_error_handler' => [
        'error_codes_interface' => ErrorCodeInterface::class,
        'error_codes_category_size' => 10,
    ],
]);
