<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyWebhook\Tests\Fixture\App\Signer\SecretWebhookSigner;

return App::config([
    'easy_webhook' => [
        'signature' => [
            'secret' => 'some-secret',
            'signer' => SecretWebhookSigner::class,
        ],
    ],
]);
