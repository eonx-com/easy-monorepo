<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyApiPlatform\Tests\Application\Bundle\AdvancedSearchFilterServiceTest
 */
return App::config([
    'monolog' => [
        'handlers' => [
            'main' => [
                'type' => 'test',
            ],
        ],
    ],
]);
