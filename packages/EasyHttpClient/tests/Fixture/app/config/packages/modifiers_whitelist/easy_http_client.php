<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyHttpClient\Tests\Fixture\App\Modifier\SomeHeaderModifier;

return App::config([
    'easy_http_client' => [
        'decorate_default_client' => true,
        'easy_bugsnag' => false,
        'modifiers' => [
            'whitelist' => [SomeHeaderModifier::class],
        ],
    ],
]);
