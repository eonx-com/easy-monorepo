<?php
declare(strict_types=1);

use EonX\EasyPagination\Bundle\EasyPaginationBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;

return [
    FrameworkBundle::class => [
        'all' => true,
    ],
    EasyPaginationBundle::class => [
        'all' => true,
    ],
];
