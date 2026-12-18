---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

The purpose of this package is to ease running PHP applications within a serverless context by taking care of low level
and repetitive functionalities so things should "just work".

### Features

- **AppMetric**: sends app metrics.
- **Asset**: `PrefixedUrlPackage` adds a URL prefix to asset paths.
- **Aws**: runs Symfony apps on AWS Lambda: runtime, HTTP handler, console application and secrets helper.
- **Cache**: `DynamoDbAdapter` stores cache items in DynamoDB.
- **Datadog**: links the trace of an SQS message to the trace that sent it, and adds PHP runtime data.
- **Doctrine**: `ManagersChecker` checks the Doctrine managers after a request.
- **EasyAdmin**: resets the EasyAdmin state after each request.
- **EasyBugsnag**: adds AWS Lambda data to Bugsnag reports.
- **Event**: `ServerlessWorkerMessageFailedEvent` occurs when the SQS handler fails to handle a message.
- **Health**: a health check route with health checkers.
- **Messenger**: an SQS handler for Lambda. It resets the services after each message.
- **Monolog**: `PhpSourceProcessor` adds `source: php` to the extra data of log records.
- **SecurityHeader**: adds security headers to responses.
- **State**: runs the state checkers after each request in Lambda.
- **Laravel**: `EasyServerlessServiceProvider` registers AppMetric, Health, the Datadog PHP runtime data and `SqsHandler`, an SQS handler for the Laravel queue that runs the state checkers. The other modules are Symfony only. `SecurityHeadersResponseMiddleware` and `OctaneHttpHandler` are in `laravel/`, but you must register them yourself.

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-serverless
```

<br>

### Require dependencies

This package relies on [Bref][2] and its [Symfony Bridge][3] so make sure you do require them in your project:

```bash
$ composer require bref/bref
$ composer require bref/symfony-bridge
```

<br>

### SQS handler retries (Symfony Messenger)

`EonX\EasyServerless\Messenger\SqsHandler\SqsHandler` does not send failed messages back to the transport. When a
message fails, the handler keeps the same SQS message and changes its visibility timeout. SQS then delivers it again
after the delay. The handler counts attempts with the SQS `ApproximateReceiveCount` attribute.

Two settings control the retries:

- `$appMaxRetries` argument of the `SqsHandler` service (default `4`): the maximum number of **attempts** of a
  message, including the first one. This is a hard limit: the handler does not execute a message received more than
  `appMaxRetries` times. The default is the first attempt and the 3 retries of the default retry strategy
  (`max_retries: 3`).
- The retry strategy of the transport (`retry_strategy` in the Messenger config): it decides whether the handler asks
  SQS for a retry after a failure, and the delay. `max_retries` is the maximum number of **retries** after the first
  attempt.

The retry strategy stops asking for retries after `max_retries` retries, so a failing message usually runs
`min(appMaxRetries, max_retries + 1)` times. Only `appMaxRetries` is a hard limit: without partial batch failure,
when another record fails the Lambda invocation, SQS gives the whole batch back, and a message that the retry strategy
already stopped (or that succeeded) runs again while its receive count is within `appMaxRetries`. To use all the
retries of the strategy, set `appMaxRetries` to `max_retries + 1`. The default does this for `max_retries: 3`; set
`appMaxRetries` explicitly for another value of `max_retries` or for a custom retry strategy.

When you use the default `appMaxRetries`, check these two settings:

- Set the `maxReceiveCount` of the queue to `4` (a higher value works only with partial batch failure, see below).
  With `3`, SQS moves the message to the DLQ before its fourth attempt, so the handler never reports the last
  failure: no "will not be retried" log and no `ServerlessWorkerMessageFailedEvent` with `willRetry = false`.
- If `max_retries` is less than `3`, the retry strategy stops before the fourth attempt. The handler then acknowledges
  the message, and it does not go to the DLQ. Set `appMaxRetries` to `max_retries + 1`.

When a failed attempt is the last one, the handler logs "SQS Record failed to process but will not be retried" and
dispatches `ServerlessWorkerMessageFailedEvent` with `willRetry = false`. Then:

- On the attempt that reaches `appMaxRetries`, the handler does not acknowledge the record, so SQS keeps the message.
  With partial batch failure, it puts the message back in the queue with a delay of 1 second. Without it, it throws an
  exception: the Lambda invocation fails and SQS gives the whole batch back. SQS moves the message to the dead letter
  queue (DLQ) when the receive count is more than the `maxReceiveCount` of the redrive policy. Thus, set
  `maxReceiveCount` to `appMaxRetries`: the message then goes to the DLQ after its last attempt in both modes. A higher
  value works only with partial batch failure (`ReportBatchItemFailures`): the handler puts the message back in the
  queue without executing it on each receive, until SQS moves it to the DLQ. Without partial batch failure, the
  handler acknowledges such a message, and SQS deletes it.
- When the retry strategy stops before `appMaxRetries`, the handler acknowledges the record. SQS deletes the message,
  and it does not go to the DLQ. SQS only counts receives, so on a next receive the handler could not tell whether the
  message was executed or only received (for example skipped below the Lambda time threshold). To send all failed
  messages to the DLQ, set `appMaxRetries` to `max_retries + 1`.

The receive count also grows when a message is received but not executed: skipped by the handler, given back with
the batch, or after a Lambda timeout. These receives count as attempts.

The log record has this context:

- `attempt`: the number of the attempt (the SQS `ApproximateReceiveCount`).
- `app_max_retries`: the value of `appMaxRetries`.
- `retry_stop_reason`: why the message will not be retried. `retry_strategy` (the retry strategy does not allow one more
  retry, or the transport has no retry strategy), `app_max_retries` (the retry strategy allows one more retry, but
  the attempt is the last one allowed by `appMaxRetries`) or `unrecoverable`.

If the message fails with an exception that implements `UnrecoverableExceptionInterface`, the handler does not retry
it and does not put it back in the queue. SQS deletes the message, and it does not go to the DLQ.

The handler dispatches `ServerlessWorkerMessageFailedEvent` for each failed attempt. It does not dispatch the Symfony
`WorkerMessageFailedEvent`, because the Messenger listeners of that event send the message again. The
`EasyErrorHandlerBundle` reports the failure from a listener of `ServerlessWorkerMessageFailedEvent`. Without this
bundle, the handler does not report the failure.

Example: `max_retries: 3`, `delay: 10000`, `multiplier: 8`, the default `appMaxRetries` and `maxReceiveCount: 4` give
4 attempts with delays of 10 s, 80 s and 640 s between them. Then the message goes to the DLQ.

<br>

### SQS handler retries (Laravel)

`EonX\EasyServerless\Laravel\SqsHandlers\SqsHandler` uses the same approach. The number of attempts of a job is
the SQS `ApproximateReceiveCount`.

- `max_retries` of the queue connection (`appMaxRetries`, default `3`) is the maximum number of attempts of a job,
  including the first one. The default stays `3`, as Laravel has no retry strategy to match.
- `$tries` of the job can only lower this limit. A value of `0` or less (unlimited in Laravel), or more than
  `max_retries`, gives `max_retries`. In this case, the handler logs a warning when the job fails on its last attempt.
- The delay before the next attempt is the delay given to `release()`. When the job throws an exception, the worker
  releases it with the `$backoff` of the job for this attempt. When the job calls `$this->release($delay)` itself,
  this explicit delay is used, even if the job also has a `$backoff`. The delay is at least 1 second and at most
  42000 seconds: SQS limits it to 12 hours from when the message was received.

On the last attempt, the worker fails the job (the `failed()` method of the job is called), and the handler logs
"SQS Record failed to process but will not be retried". If the job calls `$this->release()` on its last attempt, the
handler fails it like the worker would do on the next attempt. Then:

- On the attempt that reaches `max_retries`, the handler does not acknowledge the record, as for Symfony: it puts the
  message back in the queue with partial batch failure, and throws an exception without it. Set `maxReceiveCount` to
  `max_retries` so the message goes to the DLQ after its last attempt.
- When the job reaches its own `$tries` before `max_retries`, the handler puts the message back in the queue with
  partial batch failure. When the message comes back, the handler puts it back again without running the job, until
  SQS moves it to the DLQ. Without partial batch failure, the handler acknowledges the record and logs a warning: SQS
  deletes the message, and it does not go to the DLQ.
- The handler does not put the message back in the queue when the job has `$tries = 1`, or when the job failed before
  its last attempt (for example `$this->fail()` in the job, `FailOnException` or `$maxExceptions`). SQS deletes these
  messages, and they do not go to the DLQ.

For FIFO queues, when the handler puts a message back in the queue, the next messages of the same message group in
the batch are put back in the queue too, to keep their order.

Without partial batch failure (`partial_batch_failure: false`), the handler also throws an exception for a retry: the
Lambda invocation fails, and SQS gives the whole batch back.

The log record has the same context as for Symfony. The values of `retry_stop_reason` are `job_max_tries` (the
`$tries` of the job), `app_max_retries` (`max_retries` of the queue connection), `job_failed` (the job failed before
its last attempt) and `unrecoverable` (`$tries = 1`).

<br>

### Datadog

When the [ddtrace extension][4] is loaded, PHP runtime information (version, SAPI, OS, memory limit, OPcache/JIT
status, extra version if set) is added as `php.*` tags on the root span of incoming requests, messages/jobs and
console commands, and `PHP_VERSION_ID` is added as the `php.version_id` metric.
Nothing happens when the extension is not loaded or no trace is active. Console commands and workers only have a root
span when `DD_TRACE_CLI_ENABLED=true` is set. OPcache/JIT status comes from `opcache_get_status()`, or from the ini
settings when `opcache.restrict_api` is set.

In Symfony, each SQS record handled by the `SqsHandler` also gets its own trace, connected to the trace that sent the
message. The Symfony Messenger integration of the extension adds the Datadog context of the sender to the envelope (as a
`SerializerStamp`), but only reads it back in `Worker::handleMessage()`, which the `SqsHandler` does not call. Like the
integration, the record trace continues the trace of the sender, or only links to it when
`DD_TRACE_SYMFONY_MESSENGER_DISTRIBUTED_TRACING=false`. Records without this context are handled as before.

Disable it with `datadog.enabled: false` in the Symfony bundle config, or `easy-serverless.datadog.enabled` set to
`false` in Laravel. In Laravel, requests are covered by a global middleware registered first, so
unmatched routes and requests short-circuited by other global middleware (e.g. maintenance mode) are enriched as well.

<br>

### Lock TTL in AWS Lambda

When the Lambda function times out or the runtime stops (for example, out of memory), a lock acquired with
`processWithLock()` is not released. It stays until its TTL ends. If SQS delivers the message again before that,
`ProcessWithLockMiddleware` of [EasyLock][5] finds the old lock. With `retry: false`, the message is removed from the
queue without being handled, and it does not go to the DLQ.

When `EasyLockBundle` is enabled, this bundle decorates `EonX\EasyLock\Common\Locker\LockerInterface` with
`EonX\EasyServerless\EasyLock\Locker\LambdaDeadlineLocker`. In a Lambda invocation, the TTL of a lock acquired with
`processWithLock()` is never longer than the remaining time of the invocation plus a margin. The limit applies to all
invocations: SQS messages, HTTP requests and console commands. Outside Lambda, the TTL does not change.

This changes the behaviour after the upgrade: in Lambda, a TTL that is longer than this limit becomes shorter. The limit
itself does not make a lock expire while its handler runs, because a handler cannot run longer than its invocation.
A shorter TTL, such as the default of 300 seconds, can still expire while the handler runs. Set a TTL in the lock data
that is longer than the maximum duration of the handler.

```yaml
easy_serverless:
    easy_lock:
        # Set to false to keep the TTL of the lock data
        enabled: true
        # Seconds added to the remaining time of the invocation
        ttl_margin_seconds: 5
```

Conditions:

- The SQS visibility timeout must be longer than the function timeout plus `ttl_margin_seconds`. Otherwise, SQS can
  deliver the message again before the lock expires.
- The minimum TTL is 1 second.
- `createLock()` is not limited. A lock that the application creates directly keeps its TTL.
- The limit is for the Symfony bundle only. Laravel applications keep the TTL of the lock data.
- When the lock is already acquired, the TTL in the log record of `ProcessWithLockMiddleware` (`ttl`) and of
  `SqsHandler` (`requested_ttl`) is the TTL requested by the message. It is not the TTL of the lock that is held.

When the lock of a message is already acquired, `SqsHandler` does not log "was handled successfully". It logs an
`info` record with the `resource` and `requested_ttl` of the lock instead. It still dispatches
`WorkerMessageHandledEvent`.

This record is not available for the batch items of EasyBatch, because its `ProcessBatchItemMiddleware` does not add
`LockNotAcquiredStamp`. By default, a batch item is retried when its lock is already acquired. If the application
replaces `BatchItemLockFactoryInterface` with a factory that uses `retry: false`, `SqsHandler` logs "was handled
successfully" for this batch item.

For critical messages, use `retry: true` in the lock data: the message is retried. It then goes to the DLQ only if the
queue has a redrive policy and the retry strategy does not stop before `appMaxRetries`. See "SQS handler retries
(Symfony Messenger)" for these settings. Enable partial batch failure too: the `$partialBatchFailure: true` argument of
the `SqsHandler` service, and `ReportBatchItemFailures` on the event source mapping. Without it, each retry fails the
full batch.

[1]: https://getcomposer.org/
[2]: https://packagist.org/packages/bref/bref
[3]: https://packagist.org/packages/bref/symfony-bridge
[4]: https://docs.datadoghq.com/tracing/trace_collection/automatic_instrumentation/dd_libraries/php/
[5]: https://packagist.org/packages/eonx-com/easy-lock
