<?php
declare(strict_types=1);

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use EonX\EasyBatch\Bundle\EasyBatchBundle;
use EonX\EasyEncryption\Bundle\EasyEncryptionBundle;
use EonX\EasyEventDispatcher\Bundle\EasyEventDispatcherBundle;
use EonX\EasyLock\Bundle\EasyLockBundle;
use EonX\EasyRandom\Bundle\EasyRandomBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;

return [
    DoctrineBundle::class => ['all' => true],
    EasyBatchBundle::class => ['all' => true],
    EasyEncryptionBundle::class => ['all' => true, 'no_easy_encryption' => false],
    EasyEventDispatcherBundle::class => ['all' => true],
    EasyLockBundle::class => ['all' => true],
    EasyRandomBundle::class => ['all' => true],
    FrameworkBundle::class => ['all' => true],
];
