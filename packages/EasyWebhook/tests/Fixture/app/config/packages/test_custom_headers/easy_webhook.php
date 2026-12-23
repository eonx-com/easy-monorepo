<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_webhook' => [
        'event' => [
            'header' => 'X-Some-Event',
        ],
        'id' => [
            'header' => 'X-Some-Id',
        ],
        'method' => 'PUT',
        'signature' => [
            'header' => 'X-Some-Signature',
            'secret' => 'some-secret',
        ],
    ],
]);
