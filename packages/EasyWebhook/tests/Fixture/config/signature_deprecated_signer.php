<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyWebhook\Common\Signer\Rs256WebhookSigner;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('easy_webhook', [
        'signature' => [
            'signer' => Rs256WebhookSigner::class,
        ],
    ]);
};
