<?php
declare(strict_types=1);

namespace EonX\EasyLock\Bundle\Enum;

enum ConfigParam: string
{
    case Connection = 'easy_lock.param.connection';

    case LockContentionRetryDelay = 'easy_lock.lock_contention_retry_delay';

    case LockContentionRetryEnabled = 'easy_lock.lock_contention_retry_enabled';

    case LockContentionRetryJitter = 'easy_lock.lock_contention_retry_jitter';

    case LockContentionRetryMaxDelay = 'easy_lock.lock_contention_retry_max_delay';

    case LockContentionRetryMaxRetries = 'easy_lock.lock_contention_retry_max_retries';

    case LockContentionRetryMultiplier = 'easy_lock.lock_contention_retry_multiplier';

    case LockContentionRetryTransports = 'easy_lock.lock_contention_retry_transports';

    case MessengerMiddlewareEnabled = 'easy_lock.messenger_middleware_enabled';

    case MessengerMiddlewareLockNotAcquiredLogLevel = 'easy_lock.messenger_middleware_lock_not_acquired_log_level';
}
