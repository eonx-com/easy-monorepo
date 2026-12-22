---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

The purpose of this package isn't to be used within a project by the application as there is no point in creating
another level of abstraction in that case BUT only to allow eonx-com packages to dispatch events without
having to think about the event dispatcher used by each of our projects.

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-lock
```

<br>

### Usage

The Symfony Lock component has an excellent [documentation][2] and we recommend referring to it.

###### Connection

To work with this package you simply have to register the connection to use for the locks store as a service under
the `easy_lock.connection` id. This connection will be given to the [StoreFactory][3], so its value can be anything
supported by the Lock component.

###### Store

If defining the connection doesn't work for you, you can override the store instance within the service container under
the `easy_lock.store` id.

###### Lock factory

The package registers a `Symfony\Component\Lock\LockFactory` built on its own store and logger under the
`easy_lock.lock_factory` id, so there is no need to create your own instance of the lock factory. Wire it explicitly
where you need it:

```php
use Symfony\Component\Lock\LockFactory;

final readonly class MyService
{
    public function __construct(
        private LockFactory $lockFactory,
    ) {
    }

    public function doSomething(): void
    {
        $lock = $this->lockFactory->createLock('my-resource');

        // ...
    }
}
```

```php
// config/services.php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use App\Service\MyService;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(MyService::class)
        ->arg('$lockFactory', service('easy_lock.lock_factory'));
};
```

The same lock factory instance is used by `EonX\EasyLock\Common\Locker\LockerInterface` internally.

Nothing is registered under the `Symfony\Component\Lock\LockFactory` class name on purpose. FrameworkBundle claims
that name as soon as `framework.lock` is enabled, which is the default once `symfony/lock` is installed, and its
default factory uses a **flock** store that does not lock across application instances. A plain `LockFactory`
type-hint therefore resolves to whatever the application configured, which is why the wiring above is explicit.

### Blocking lock

By default, `LockerInterface::processWithLock()` does not wait for a busy lock. It returns `null`, or throws
`EonX\EasyLock\Common\Exception\ShouldRetryException` when the `retry` value of the lock data is `true`.

Set `blocking` to `true` to wait until the lock is released, and then call the closure:

```php
use EonX\EasyLock\Common\ValueObject\LockData;

$result = $this->locker->processWithLock(
    LockData::create('my-resource', ttl: 60, blocking: true),
    static fn (): string => 'result'
);

// Or change existing lock data
$lockData->update(blocking: true);
```

Before you use a blocking lock, make sure that these conditions are correct for your code:

- The wait has no time limit. It ends when the lock is released, when the TTL of the lock ends, or when the process
  stops (for example, on the timeout of a Lambda function or `request_terminate_timeout` of PHP-FPM). The timeout of a
  load balancer or an HTTP client does not stop the process. Some stores, such as the flock store, do not support the
  TTL. With these stores, the wait ends only when the lock is released.
- In stores with an expiring key (for example, database and Redis), the key can expire before the store saves it, for
  example when the wait is longer than the initial TTL of the store (300 seconds by default). The locker then acquires
  the lock again, a maximum of 10 times. After that, it throws
  `Symfony\Component\Lock\Exception\LockAcquiringException`. This maximum is not a time limit for the wait.
- Do not wait for a lock in an open transaction on the database connection of the store. On PostgreSQL, the waiting
  process keeps the row of the lock locked until its transaction ends, so the owner cannot release the lock. Both
  processes can then wait without end. Acquire the lock before you start the transaction, or use a different
  connection for the store.
- The `retry` value has no effect on a busy lock, because the locker waits for the lock.
- The lock is not reentrant. If the closure acquires a blocking lock for the same resource, it waits for itself until
  the TTL ends, or without end when the store does not support the TTL. The advisory lock stores of PostgreSQL and MySQL
  throw `Symfony\Component\Lock\Exception\LockConflictedException` immediately in this case.
- The state can change during the wait. Read the data that the closure uses again after the lock is acquired.

### Lock deadline

Set `deadline` (a Unix timestamp in seconds) to the time when the process stops for certain, for example the timeout of
a Lambda function. The TTL is then never longer than the remaining time until the deadline, with a minimum of 1 second.
For a blocking lock, the locker calculates the TTL again after the lock is acquired:

```php
LockData::create('my-resource', ttl: 600, blocking: true, deadline: $processStopTimestamp);
```

The deadline does not stop the wait or the closure. Do not use it as a time limit for them: if the closure still runs
after the deadline, the lock can expire, and another process can acquire it.

### Messenger middleware and busy locks

`EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware` handles messages consumed by a worker when the
message implements `EonX\EasyLock\Common\ValueObject\WithLockDataInterface` or the envelope has
`EonX\EasyLock\Messenger\Stamp\WithLockDataStamp`. The middleware acquires the lock before it calls the handler and
releases the lock after the handler returns.

When another process holds the lock and the `blocking` value of the lock data is `true`, the worker waits for the lock
and then calls the handler. The worker does not handle other messages during the wait. The visibility timeout of the
transport (`redeliver_timeout` for the Doctrine transport) must be longer than the wait plus the time of the handler.
Otherwise, the transport delivers the message again, and the handler runs two times for the same message. For transports
that support it, such as SQS, the `--keepalive` option of `messenger:consume` extends the timeout while the worker runs.
The option needs the `pcntl` extension, and stores that wait natively (flock, semaphore, advisory locks) can delay it
until the wait ends. Make the handler idempotent, because the duration of the wait is not limited.

`WithLockDataStamp` sets only the resource and the TTL. To use `blocking`, `retry` or `deadline`, implement
`WithLockDataInterface` in the message.

When `blocking` is `false` (default), the result depends on the `retry` value of the lock data:

- `retry` is `false` (default): the handler is not called and the message is **removed from the transport**. The
  worker acknowledges the message as if it was handled. The middleware:
  - writes a log record to the `lock` channel with the message class, the lock resource, the lock TTL
    (`300` seconds when the lock data does not set it), the transport message ID and the transport name
  - adds `EonX\EasyLock\Messenger\Stamp\LockNotAcquiredStamp` to the envelope that the bus returns to the worker.
    Only worker-side code can see this stamp: the code that receives the result of the bus dispatch in the worker
    (for example a custom SQS handler) and listeners of `WorkerMessageHandledEvent`. The code that sent the message
    to the transport does not get this envelope
- `retry` is `true`: the middleware throws `EonX\EasyLock\Common\Exception\ShouldRetryException`. The retry
  strategy of the transport decides if the message is retried. No log record is written by the middleware.

Removing the message is correct only when the process that holds the lock does the same work, for example when the
transport delivers the same message two times. If different messages use the same lock resource, the work of the
removed message is lost.

The log level is `warning` by default because many applications ignore records below `warning` for channels other than
their own. You can change it:

```php
// config/packages/easy_lock.php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Psr\Log\LogLevel;

return App::config([
    'easy_lock' => [
        'messenger' => [
            'middleware' => [
                'lock_not_acquired_log_level' => LogLevel::INFO,
            ],
        ],
    ],
]);
```

###### Lock TTL

The lock TTL is `300` seconds when the lock data does not set it. If a worker stops before it releases the lock (the
process is killed, the Lambda function times out), the lock stays until the TTL expires. Choose the TTL as follows:

- Make it longer than the longest time the handler can run. If the lock expires while the handler runs, another
  worker can handle the same message at the same time.
- Make it shorter than the time after which the transport delivers an unacknowledged message again: the visibility
  timeout for SQS, `redeliver_timeout` for the Doctrine transport. If the TTL is longer, the next delivery after a
  worker failure finds the old lock and the message is removed without being handled.

[1]: https://getcomposer.org/
[2]: https://symfony.com/doc/current/components/lock.html
[3]: https://github.com/symfony/symfony/blob/master/src/Symfony/Component/Lock/Store/StoreFactory.php
