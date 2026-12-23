<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyAsync\Tests\Fixture\App\Message\SomeFailingMessage;
use EonX\EasyAsync\Tests\Fixture\App\Message\SomeMessage;

return App::config([
    'framework' => [
        'messenger' => [
            'routing' => [
                SomeFailingMessage::class => 'async',
                SomeMessage::class => 'async',
            ],
            'transports' => [
                'async' => 'in-memory://',
            ],
        ],
    ],
]);
