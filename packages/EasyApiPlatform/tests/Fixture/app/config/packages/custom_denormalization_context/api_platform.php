<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

return App::config([
    'api_platform' => [
        'defaults' => [
            'denormalization_context' => [
                AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
            ],
        ],
    ],
]);
