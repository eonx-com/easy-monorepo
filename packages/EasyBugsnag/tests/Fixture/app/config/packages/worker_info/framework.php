<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyBugsnag\Tests\Fixture\App\Message\SomeMessage;

return App::config([
    'framework' => [
        'messenger' => [
            'transports' => [
                'async' => 'in-memory://',
            ],
            'routing' => [
                SomeMessage::class => 'async',
            ],
        ],
    ],
]);
