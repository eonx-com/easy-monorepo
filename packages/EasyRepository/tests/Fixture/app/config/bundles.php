<?php
declare(strict_types=1);

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use EonX\EasyPagination\Bundle\EasyPaginationBundle;
use EonX\EasyRepository\Bundle\EasyRepositoryBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;

return [
    DoctrineBundle::class => [
        'all' => true,
    ],
    EasyPaginationBundle::class => [
        'test' => true,
    ],
    EasyRepositoryBundle::class => [
        'all' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
];
