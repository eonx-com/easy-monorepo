<?php
declare(strict_types=1);

namespace EonX\EasyLock\Bundle\Enum;

enum ConfigParam: string
{
    case Connection = 'easy_lock.param.connection';

    case MessengerMiddlewareEnabled = 'easy_lock.messenger_middleware_enabled';

    case MessengerMiddlewareLockContentionRetryDelay = 'easy_lock.messenger_middleware_lock_contention_retry_delay';

    case MessengerMiddlewareLockContentionRetryEnabled = 'easy_lock.messenger_middleware_lock_contention_retry_enabled';

    case MessengerMiddlewareLockContentionRetryJitter = 'easy_lock.messenger_middleware_lock_contention_retry_jitter';

    case MessengerMiddlewareLockContentionRetryMaxDelay = 'easy_lock.messenger_middleware_lock_contention_retry_max_delay';

    case MessengerMiddlewareLockContentionRetryMaxRetries = 'easy_lock.messenger_middleware_lock_contention_retry_max_retries';

    case MessengerMiddlewareLockContentionRetryMultiplier = 'easy_lock.messenger_middleware_lock_contention_retry_multiplier';

    case MessengerMiddlewareLockContentionRetryTransports = 'easy_lock.messenger_middleware_lock_contention_retry_transports';

    case MessengerMiddlewareLockNotAcquiredLogLevel = 'easy_lock.messenger_middleware_lock_not_acquired_log_level';
}
