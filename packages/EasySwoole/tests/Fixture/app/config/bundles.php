<?php
declare(strict_types=1);

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use EonX\EasyBatch\Bundle\EasyBatchBundle;
use EonX\EasyBugsnag\Bundle\EasyBugsnagBundle;
use EonX\EasyErrorHandler\Bundle\EasyErrorHandlerBundle;
use EonX\EasyEventDispatcher\Bundle\EasyEventDispatcherBundle;
use EonX\EasyLock\Bundle\EasyLockBundle;
use EonX\EasyRandom\Bundle\EasyRandomBundle;
use EonX\EasySwoole\Bundle\EasySwooleBundle;
use EonX\EasyUtils\Bundle\EasyUtilsBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;

return [
    DoctrineBundle::class => [
        'all' => true,
    ],
    EasyBatchBundle::class => [
        'easy_packages' => true,
        'easy_packages_batch_processor_not_reset' => true,
        'easy_packages_disabled' => true,
    ],
    EasyBugsnagBundle::class => [
        'easy_packages' => true,
        'easy_packages_batch_processor_not_reset' => true,
        'easy_packages_disabled' => true,
    ],
    EasyErrorHandlerBundle::class => [
        'easy_error_handler' => true,
    ],
    EasyEventDispatcherBundle::class => [
        'all' => true,
    ],
    EasyLockBundle::class => [
        'easy_packages' => true,
        'easy_packages_batch_processor_not_reset' => true,
        'easy_packages_disabled' => true,
    ],
    EasyRandomBundle::class => [
        'easy_packages' => true,
        'easy_packages_batch_processor_not_reset' => true,
        'easy_packages_disabled' => true,
    ],
    EasySwooleBundle::class => [
        'all' => true,
    ],
    EasyUtilsBundle::class => [
        'access_log' => true,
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
