<?php
declare(strict_types=1);

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use EonX\EasyAsync\Bundle\EasyAsyncBundle;
use EonX\EasyLogging\Bundle\EasyLoggingBundle;
use EonX\EasyUtils\Bundle\EasyUtilsBundle;
use EonX\EasyServerless\Bundle\EasyServerlessBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\MonologBundle\MonologBundle;

return [
    DoctrineBundle::class => [
        'all' => true,
    ],
    EasyAsyncBundle::class => [
        'all' => true,
    ],
    EasyLoggingBundle::class => [
        'all' => true,
    ],
    EasyUtilsBundle::class => [
        'all' => true,
    ],
    EasyServerlessBundle::class => [
        'serverless' => true,
        'serverless_close_disabled' => true,
        'serverless_default_idle_time' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
    MonologBundle::class => [
        'all' => true,
    ],
];
