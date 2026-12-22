<?php
declare(strict_types=1);

use EonX\EasyApiToken\Bundle\EasyApiTokenBundle;
use EonX\EasyBugsnag\Bundle\EasyBugsnagBundle;
use EonX\EasySecurity\Bundle\EasySecurityBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;

return [
    EasyApiTokenBundle::class => [
        'all' => true,
    ],
    EasyBugsnagBundle::class => [
        'all' => true,
        'test_easy_bugsnag_bundle_missing' => false,
    ],
    EasySecurityBundle::class => [
        'all' => true,
    ],
    FrameworkBundle::class => [
        'all' => true,
    ],
    MonologBundle::class => [
        'all' => true,
    ],
    SecurityBundle::class => [
        'all' => true,
    ],
    TwigBundle::class => [
        'all' => true,
    ],
];
