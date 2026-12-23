<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyApiPlatform\Tests\Application\Common\Factory\PaginationSchemaFactoryTest::testItBuildsSchemaWithoutMaximumItemsPerPage
 */
return App::config([
    'api_platform' => [
        'defaults' => [
            'pagination_maximum_items_per_page' => null,
        ],
    ],
]);
