<?php
declare(strict_types=1);

use EonX\EasyDecision\Bundle\EasyDecisionBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;

return [
    EasyDecisionBundle::class => [
        'all' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
];
