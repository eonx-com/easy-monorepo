<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyApiPlatform\Common\Filter\AdvancedSearchFilter;
use EonX\EasyApiPlatform\Tests\Fixture\App\BugsnagExceptionIgnorer\Helper\IgnorerHelper;
use EonX\EasyErrorHandler\Bundle\EasyErrorHandlerBundle;
use EonX\EasyErrorHandler\Bundle\Enum\ConfigTag;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('EonX\\EasyApiPlatform\\Tests\\Fixture\\App\\', '../src/*')
        ->exclude([
            '../src/Kernel/ApplicationKernel.php',
            '../src/**/ApiResource',
            '../src/**/Config',
            '../src/**/DataTransferObject',
            '../src/**/Entity',
        ]);

    $services->alias('test.property_accessor', 'property_accessor')
        ->public();

    if (\class_exists(EasyErrorHandlerBundle::class)) {
        $services->set(IgnorerHelper::class)
            ->arg('$exceptionIgnorers', tagged_iterator(ConfigTag::BugsnagExceptionIgnorer->value))
            ->public();
    }

    $services->set('app.advanced_search_filter.product')
        ->parent(AdvancedSearchFilter::class)
        ->arg('$properties', [
            'externalId' => 'exact',
            'id' => 'exact',
            'name[partial]' => [
                'name' => 'partial',
            ],
            'name[start]' => [
                'name' => 'start',
            ],
            'replacedProductId' => 'exact',
            'supplier' => 'exact',
            'warehouse' => 'exact',
        ])
        ->tag('api_platform.filter');

    $services->set('app.advanced_search_filter.product_with_unknown_strategy')
        ->parent(AdvancedSearchFilter::class)
        ->arg('$properties', [
            'name' => 'some-unknown-strategy',
        ])
        ->tag('api_platform.filter');
};
