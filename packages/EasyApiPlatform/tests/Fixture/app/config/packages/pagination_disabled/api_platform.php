<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyApiPlatform\Tests\Application\Common\Factory\PaginationSchemaFactoryTest::testItBuildsArraySchemaWhenPaginationIsDisabled
 */
return App::config([
    'api_platform' => [
        'defaults' => [
            'pagination_enabled' => false,
        ],
    ],
]);
