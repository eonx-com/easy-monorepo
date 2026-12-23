<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyDoctrine\AwsRds\Resolver\AwsRdsConnectionParamsResolver;
use EonX\EasySwoole\Tests\Stub\Provider\AwsRdsAuthTokenProviderStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(AwsRdsAuthTokenProviderStub::class);
    $services->set(AwsRdsConnectionParamsResolver::class)
        ->arg('$authTokenProvider', service(AwsRdsAuthTokenProviderStub::class));
};
