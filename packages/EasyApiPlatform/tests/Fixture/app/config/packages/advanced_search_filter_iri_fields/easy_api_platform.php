<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyApiPlatform\Tests\Application\Common\Filter\AdvancedSearchFilterTest::testItFiltersByIriInConfiguredIriField
 */
return App::config([
    'easy_api_platform' => [
        'advanced_search_filter' => [
            'iri_fields' => ['externalId', 'replacedProductId'],
        ],
    ],
]);
