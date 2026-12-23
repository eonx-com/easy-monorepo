<?php
declare(strict_types=1);

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use EonX\EasyErrorHandler\Bundle\EasyErrorHandlerBundle;
use EonX\EasyEventDispatcher\Bundle\EasyEventDispatcherBundle;
use EonX\EasyHttpClient\Bundle\EasyHttpClientBundle;
use EonX\EasyLock\Bundle\EasyLockBundle;
use EonX\EasyRandom\Bundle\EasyRandomBundle;
use EonX\EasyRequestId\Bundle\EasyRequestIdBundle;
use EonX\EasyWebhook\Bundle\EasyWebhookBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;

return [
    DoctrineBundle::class => [
        'all' => true,
    ],
    EasyErrorHandlerBundle::class => [
        'all' => true,
    ],
    EasyEventDispatcherBundle::class => [
        'all' => true,
    ],
    EasyHttpClientBundle::class => [
        'all' => true,
    ],
    EasyLockBundle::class => [
        'all' => true,
    ],
    EasyRandomBundle::class => [
        'all' => true,
    ],
    EasyRequestIdBundle::class => [
        'all' => true,
    ],
    EasyWebhookBundle::class => [
        'all' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
    MonologBundle::class => [
        'all' => true,
    ],
    TwigBundle::class => [
        'all' => true,
    ],
];
