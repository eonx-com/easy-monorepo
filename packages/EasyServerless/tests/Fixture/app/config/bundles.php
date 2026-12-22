<?php
declare(strict_types=1);

use Bref\Symfony\Messenger\BrefMessengerBundle;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use EasyCorp\Bundle\EasyAdminBundle\EasyAdminBundle;
use EonX\EasyBugsnag\Bundle\EasyBugsnagBundle;
use EonX\EasyEventDispatcher\Bundle\EasyEventDispatcherBundle;
use EonX\EasyPagination\Bundle\EasyPaginationBundle;
use EonX\EasyServerless\Bundle\EasyServerlessBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;

return [
    BrefMessengerBundle::class => [
        'all' => true,
    ],
    DoctrineBundle::class => [
        'all' => true,
    ],
    EasyAdminBundle::class => [
        'test_easy_admin' => true,
    ],
    EasyBugsnagBundle::class => [
        'all' => true,
    ],
    EasyEventDispatcherBundle::class => [
        'all' => true,
    ],
    EasyPaginationBundle::class => [
        'all' => true,
    ],
    EasyServerlessBundle::class => [
        'all' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
    SecurityBundle::class => [
        'test_easy_admin' => true,
    ],
    TwigBundle::class => [
        'test_easy_admin' => true,
    ],
    TwigComponentBundle::class => [
        'test_easy_admin' => true,
    ],
];
