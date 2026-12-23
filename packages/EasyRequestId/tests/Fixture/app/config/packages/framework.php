<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyRequestId\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;

return App::config([
    'framework' => [
        'http_client' => [
            'mock_response_factory' => TestResponseFactory::class,
        ],
        'messenger' => [
            'routing' => [
                SomeMessage::class => 'async',
            ],
            'transports' => [
                'async' => 'in-memory://?serialize=true',
            ],
        ],
        'test' => true,
        'validation' => true,
    ],
]);
