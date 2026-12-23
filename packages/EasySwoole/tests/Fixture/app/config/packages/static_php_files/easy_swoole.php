<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_swoole' => [
        'static_php_files' => [
            'allowed_dirs' => ['/some-missing-dir', '%kernel.project_dir%/page/'],
            'allowed_filenames' => ['missing_page.php', 'output_page.php', 'response_page.php'],
        ],
    ],
]);
