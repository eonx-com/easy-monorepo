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
$services->set(MyService::class)
    ->arg('$lockFactory', service('easy_lock.lock_factory'));
```

The same lock factory instance is used by `EonX\EasyLock\Common\Locker\LockerInterface` internally.

Nothing is registered under the `Symfony\Component\Lock\LockFactory` class name on purpose. FrameworkBundle claims
that name as soon as `framework.lock` is enabled, which is the default once `symfony/lock` is installed, and its
default factory uses a **flock** store that does not lock across application instances. A plain `LockFactory`
type-hint therefore resolves to whatever the application configured, which is why the wiring above is explicit.

### Messenger middleware and busy locks

`EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware` handles messages consumed by a worker when the
message implements `EonX\EasyLock\Common\ValueObject\WithLockDataInterface` or the envelope has
`EonX\EasyLock\Messenger\Stamp\WithLockDataStamp`. The middleware acquires the lock before it calls the handler and
releases the lock after the handler returns.

When another process holds the lock, the result depends on the `retry` value of the lock data:

- `retry` is `false` (default): the handler is not called and the message is **removed from the transport**. The
  worker acknowledges the message as if it was handled. The middleware:
  - writes a log record to the `lock` channel with the message class, the lock resource, the lock TTL
    (`300` seconds when the lock data does not set it), the transport message ID and the transport name
  - adds `EonX\EasyLock\Messenger\Stamp\LockNotAcquiredStamp` to the envelope that the bus returns to the worker.
    Only worker-side code can see this stamp: the code that receives the result of the bus dispatch in the worker
    (for example a custom SQS handler) and listeners of `WorkerMessageHandledEvent`. The code that sent the message
    to the transport does not get this envelope
- `retry` is `true`: the middleware throws `EonX\EasyLock\Common\Exception\ShouldRetryException`. The retry
  strategy of the transport decides if the message is retried. No log record is written by the middleware. To retry
  such messages with a separate retry limit, see the "Lock contention retries" section below.

Removing the message is correct only when the process that holds the lock does the same work, for example when the
transport delivers the same message two times. If different messages use the same lock resource, the work of the
removed message is lost.

The log level is `warning` by default because many applications ignore records below `warning` for channels other than
their own. You can change it:

```php
// config/packages/easy_lock.php
namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Psr\Log\LogLevel;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('easy_lock', [
        'messenger' => [
            'middleware' => [
                'lock_not_acquired_log_level' => LogLevel::INFO,
            ],
        ],
    ]);
};
```

###### Lock TTL

The lock TTL is `300` seconds when the lock data does not set it. If a worker stops before it releases the lock (the
process is killed, the Lambda function times out), the lock stays until the TTL expires. Choose the TTL as follows:

- Make it longer than the longest time the handler can run. If the lock expires while the handler runs, another
  worker can handle the same message at the same time.
- Make it shorter than the time after which the transport delivers an unacknowledged message again: the visibility
  timeout for SQS, `redeliver_timeout` for the Doctrine transport. If the TTL is longer, the next delivery after a
  worker failure finds the old lock and the message is removed without being handled.

###### Lock contention retries

By default, a message that throws `ShouldRetryException` is retried by the retry strategy of the transport. The wait
for a lock and real errors then use the same retry count: a message that waits for a lock several times has fewer
retries left for real errors, and the short delays of the default strategy can send it to the failure transport
while the lock is still held.

You can give lock contention its own retry limit and delays:

```php
// config/packages/easy_lock.php
namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('easy_lock', [
        'messenger' => [
            'middleware' => [
                'lock_contention_retry' => [
                    'enabled' => true,
                    // The values below are the defaults
                    'max_retries' => 13,
                    'delay' => 5000, // milliseconds
                    'multiplier' => 2,
                    'max_delay' => 600000, // milliseconds
                    'jitter' => 0.1,
                    // Names of the transports to retry for. Empty for all the transports.
                    // A name that is not a transport of Symfony Messenger fails the container build
                    'transports' => [],
                ],
            ],
        ],
    ]);
};
```

When this option is enabled and a message consumed by a worker does not acquire a lock with `retry: true` (the
locker throws `ShouldRetryException`), the middleware:

- sends the message again to the transport it came from, with a delay and with
  `EonX\EasyLock\Messenger\Stamp\LockContentionRetryStamp`, which holds the number of lock contention retries. The
  `RedeliveryStamp` retry count is not changed, so the retries for real errors stay available
- writes a log record with the `lock_not_acquired_log_level` level and adds `LockNotAcquiredStamp` to the returned
  envelope. The worker acknowledges the original message. No error is reported
- throws `EonX\EasyLock\Messenger\Exception\LockContentionRetriesExhaustedException` when the message used all its
  lock contention retries. This exception is unrecoverable: the message is not retried and goes to the failure
  transport, where you can retry it manually

With the default values the message waits for the lock for about 70 minutes in total.

The number of lock contention retries starts again when the transport retries the message after a real error
(the `RedeliveryStamp` retry count changes). So a message that waited for a lock, then failed in its handler, can
wait for the lock again.

A `ShouldRetryException` that your own code throws has no lock data. The middleware does not use the lock
contention retry for it: the retry strategy of the transport retries the message.

This also applies when a handler acquires a lock with `LockerInterface::processWithLock()` and `retry` is `true`,
and all the handlers that failed did so with `ShouldRetryException`. Handlers that already handled the message are
not called again.

The middleware does not use the lock contention retry, and throws the exception as before, when:

- the message is a batch item of `eonx-com/easy-batch`, which has its own logic for items that are not handled
- the message is retried from the failure transport
- the transport of the message is not in the `transports` option, is not known or cannot send messages
- the message is handled in a scheduler transport of `symfony/scheduler` (`scheduler_*`), which cannot send
  messages. To retry a scheduled message when its lock is busy, redispatch it to a transport that can send messages:
  use `RedispatchMessage` or the `transports` argument of `AsCronTask` and `AsPeriodicTask`

Limitations:

- Only lock data with `retry: true` throws `ShouldRetryException`. Messages with `retry: false` are still removed
  from the transport when the lock is busy.
- Do not enable this option for a transport that is consumed by the SQS handler of `eonx-com/easy-serverless`
  (AWS Lambda). This handler has no failure transport and does not send a message with an unrecoverable exception
  to the dead letter queue: when the message used all its lock contention retries, it is removed and only an error
  is logged. If the application also has transports consumed by a worker, give their names in the `transports`
  option.
- Do not enable this option for Amazon SQS FIFO queues. They do not support a delay per message, so the retries
  happen immediately and the retry limit is used in seconds.
- Do not enable this option for an AMQP transport with more than one queue bound to its exchange. The message for
  retry has no `RedeliveryStamp` when it did not fail with a real error before, so the AMQP transport publishes it
  to the exchange again and all the bound queues receive it.
- The serializer of the transport must keep the stamps of the message, as the default serializer of Symfony Messenger
  does. A serializer that does not keep `LockContentionRetryStamp` (for example `MessageSerializer` of
  `eonx-com/easy-async`) loses the retry count, so the message is retried without a limit. Do not enable this
  option for a transport with such a serializer, or leave it out of the `transports` option.
- The message for retry is a new message in the transport. When the application counts the retries for real errors
  from the receive count of the transport (for example the SQS handler of `eonx-com/easy-serverless`), this count
  starts again.
- The message is sent for retry before the original message is acknowledged. If the acknowledgement fails, the
  transport delivers the original message again, like with the standard retry of Symfony Messenger.

###### Refreshing locks on keepalive

A handler that runs longer than the lock TTL loses its lock. `messenger:consume --keepalive` keeps the current
message alive in the transport while the handler runs, but it does not refresh the lock. Enable this option to
refresh, on the same alarm signal, all the locks that `LockerInterface::processWithLock()` holds in the worker
process:

```php
// config/packages/easy_lock.php
namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('easy_lock', [
        'refresh_locks_on_keepalive' => true,
    ]);
};
```

Each refresh sets the expiration of the lock to its TTL again, so a short TTL is enough for a long handler. If a
refresh fails, a `warning` record is written to the `lock` channel and the handler continues.

Requirements:

- `symfony/console` and the `pcntl` extension must be installed, and the worker must run with `--keepalive`. Without
  the alarm signal nothing is refreshed, for example in AWS Lambda.
- The worker must run through the console `Application`, for example with `bin/console messenger:consume`. Only the
  `Application` dispatches the console signal events. If the runtime returns the `messenger:consume` command itself,
  these events are not dispatched and nothing is refreshed.
- The keepalive interval must be shorter than the lock TTL.
- The transport must support keepalive. For Amazon SQS set `visibility_timeout` in the transport options, and set
  `buffer_size` to `1`: keepalive covers only the message that is being handled, and the other messages in the
  buffer become visible again.

Be careful with the lock store connection. The refresh runs in the signal handler on the connection of the lock
store. When this is the connection that the handler uses, and the handler is inside a database transaction:

- the refresh is part of this transaction. It is rolled back with it, and it fails if the transaction is already
  aborted
- the lock row stays locked until the transaction ends, so another process that tries to acquire this lock waits
  instead of failing immediately

To avoid this, use a dedicated connection for the lock store (the `connection` option or the `easy_lock.connection`
service).

If a lock is already expired when it is refreshed, the result depends on what happened to it:

- no other process acquired it: the refresh acquires the lock again and nothing is logged
- another process acquired it: the refresh fails and a warning is logged. The handler continues without the lock,
  while the other process can do the same work

So keep the keepalive interval well below the TTL.

This option is available only for the Symfony bundle.

[1]: https://getcomposer.org/
[2]: https://symfony.com/doc/current/components/lock.html
[3]: https://github.com/symfony/symfony/blob/master/src/Symfony/Component/Lock/Store/StoreFactory.php
