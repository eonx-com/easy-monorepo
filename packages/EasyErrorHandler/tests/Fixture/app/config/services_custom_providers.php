<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyErrorHandler\Bundle\Enum\ConfigTag;
use EonX\EasyErrorHandler\Common\Provider\FromIterableErrorReporterProvider;
use EonX\EasyErrorHandler\Common\Resolver\ErrorLogLevelResolverInterface;
use EonX\EasyErrorHandler\Tests\Stub\Builder\ErrorResponseBuilderStub;
use EonX\EasyErrorHandler\Tests\Stub\Provider\ErrorResponseBuilderProviderStub;
use EonX\EasyErrorHandler\Tests\Stub\Reporter\PriorityErrorReporterStub;
use stdClass;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autoconfigure();

    $services->set(ErrorResponseBuilderProviderStub::class)
        ->args([
            [
                inline_service(stdClass::class),
                inline_service(ErrorResponseBuilderStub::class)
                    ->args(['Late', 10]),
                inline_service(ErrorResponseBuilderStub::class)
                    ->args(['Early', -10]),
            ],
        ]);

    $services->set(FromIterableErrorReporterProvider::class)
        ->args([
            [
                inline_service(stdClass::class),
                inline_service(PriorityErrorReporterStub::class)
                    ->args([service(ErrorLogLevelResolverInterface::class), service('logger'), 'Late', 10]),
                inline_service(PriorityErrorReporterStub::class)
                    ->args([service(ErrorLogLevelResolverInterface::class), service('logger'), 'Early', -10]),
            ],
        ]);

    $services->set('some_foreign_service', stdClass::class)
        ->tag(ConfigTag::ErrorReporterProvider->value)
        ->tag(ConfigTag::ErrorResponseBuilderProvider->value);
};
