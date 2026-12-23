<?php
declare(strict_types=1);

use EonX\EasyEventDispatcher\Bundle\EasyEventDispatcherBundle;
use EonX\EasyLock\Bundle\EasyLockBundle;
use EonX\EasyRandom\Bundle\EasyRandomBundle;
use EonX\EasyWebhook\Bundle\EasyWebhookBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;

return [
    EasyEventDispatcherBundle::class => [
        'all' => true,
    ],
    EasyLockBundle::class => [
        'all' => true,
    ],
    EasyRandomBundle::class => [
        'all' => true,
    ],
    EasyWebhookBundle::class => [
        'all' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
];
