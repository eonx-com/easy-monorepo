<?php
declare(strict_types=1);

use EonX\EasyNotification\Bundle\EasyNotificationBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;

return [
    EasyNotificationBundle::class => [
        'all' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
];
