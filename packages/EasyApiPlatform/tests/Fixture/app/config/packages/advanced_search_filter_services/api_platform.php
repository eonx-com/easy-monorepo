<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyApiPlatform\Tests\Application\Bundle\AdvancedSearchFilterServiceTest
 */
return App::config([
    'api_platform' => [
        'name_converter' => 'serializer.name_converter.camel_case_to_snake_case',
    ],
]);
