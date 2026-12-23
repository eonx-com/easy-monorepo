<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyWebhook\Tests\Fixture\App\Signer\SecretWebhookSigner;

return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set(SecretWebhookSigner::class);
};
