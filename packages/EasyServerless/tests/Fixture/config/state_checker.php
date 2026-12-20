<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyServerless\Tests\Stub\State\Checker\StateCheckerStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set(StateCheckerStub::class)
        ->autoconfigure();
};
