<?php
declare(strict_types=1);

use EonX\EasyEventDispatcher\Bundle\EasyEventDispatcherBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;

return [
    EasyEventDispatcherBundle::class => [
        'all' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
];
