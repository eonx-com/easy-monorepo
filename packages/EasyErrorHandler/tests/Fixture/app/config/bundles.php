<?php
declare(strict_types=1);

use EonX\EasyBugsnag\Bundle\EasyBugsnagBundle;
use EonX\EasyErrorHandler\Bundle\EasyErrorHandlerBundle;
use EonX\EasyEventDispatcher\Bundle\EasyEventDispatcherBundle;
use EonX\EasyRandom\Bundle\EasyRandomBundle;
use EonX\EasyWebhook\Bundle\EasyWebhookBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;

return [
    EasyBugsnagBundle::class => [
        'with_easy_bugsnag' => true,
    ],
    EasyErrorHandlerBundle::class => [
        'all' => true,
    ],
    EasyEventDispatcherBundle::class => [
        'with_easy_webhook' => true,
    ],
    EasyRandomBundle::class => [
        'with_easy_webhook' => true,
    ],
    EasyWebhookBundle::class => [
        'with_easy_webhook' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
];
