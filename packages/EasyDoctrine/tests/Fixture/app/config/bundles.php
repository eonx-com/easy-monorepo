<?php
declare(strict_types=1);

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle;
use EonX\EasyBugsnag\Bundle\EasyBugsnagBundle;
use EonX\EasyDoctrine\Bundle\EasyDoctrineBundle;
use EonX\EasyErrorHandler\Bundle\EasyErrorHandlerBundle;
use EonX\EasyEventDispatcher\Bundle\EasyEventDispatcherBundle;
use EonX\EasyUtils\Bundle\EasyUtilsBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\MonologBundle\MonologBundle;

return [
    EasyUtilsBundle::class => [
        'all' => true,
    ],
    EasyBugsnagBundle::class => [
        'all' => true,
    ],
    EasyErrorHandlerBundle::class => [
        'all' => true,
    ],
    EasyEventDispatcherBundle::class => [
        'all' => true,
    ],
    EasyDoctrineBundle::class => [
        'all' => true,
    ],
    DoctrineBundle::class => [
        'all' => true,
    ],
    DoctrineMigrationsBundle::class => [
        'migrations' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
    MonologBundle::class => [
        'aws_rds_monolog' => true,
    ],
];
