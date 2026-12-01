<?php
declare(strict_types=1);

namespace EonX\EasyLock\Bundle\Enum;

enum ConfigServiceId: string
{
    case Connection = 'easy_lock.connection';

    case LockFactory = 'easy_lock.lock_factory';

    case MessengerLockContentionRetryStrategy = 'easy_lock.messenger.lock_contention_retry_strategy';

    case Store = 'easy_lock.store';
}
