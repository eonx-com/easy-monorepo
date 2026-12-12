---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

Logs every incoming HTTP request and its response (method, path, query, headers, body, status code, duration,
request/correlation IDs) to a dedicated `easy_request_response_logging` log channel. All logged data is sanitized
with the EasyUtils sensitive data sanitizer. The feature is disabled by default.

It works with Symfony and Laravel. The record is written after the response is sent (the `kernel.terminate`
event in Symfony, a terminable middleware in Laravel), so it works the same way with PHP-FPM, Swoole and
serverless (Bref).

### Features

- **Common/Logger**: `RequestResponseLogger` logs a request and its response.
- **Common/Subscriber**: `RequestResponseLoggingSubscriber` logs the requests and responses of your app.
- **Laravel**: `EasyRequestResponseLoggingServiceProvider` registers the package services in Laravel. See [Install in Laravel](docs/laravel/install.md).

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-request-response-logging
```

### Integration into a project

The steps below show a Symfony project. All configuration options are listed in [Symfony install docs][2]. For
Laravel, see [Laravel install docs][3].

#### 1. Register bundles

`EasyRequestIdBundle` (with `EasyRandomBundle`, which it depends on) and `EasyUtilsBundle` are required. If one of them
is not registered, the container build fails.

```php
// config/bundles.php

return [
    // Other bundles ...

    EonX\EasyRandom\Bundle\EasyRandomBundle::class => ['all' => true],
    EonX\EasyRequestId\Bundle\EasyRequestIdBundle::class => ['all' => true],
    EonX\EasyRequestResponseLogging\Bundle\EasyRequestResponseLoggingBundle::class => ['all' => true],
    EonX\EasyUtils\Bundle\EasyUtilsBundle::class => ['all' => true],
];
```

#### 2. Enable the sensitive data sanitizer

All logged data goes through the EasyUtils sensitive data sanitizer. The sanitizer is enabled by default. Keep it
enabled and add your application specific keys to `keys_to_mask`. These keys are merged with the default keys
(`EasyUtilsBundle::SENSITIVE_DATA_DEFAULT_KEYS_TO_MASK`), so do not repeat the default keys here.

```php
// config/packages/easy_utils.php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_utils' => [
        'sensitive_data_sanitizer' => [
            'enabled' => true,
            'keys_to_mask' => [
                'paymentIntentSecret',
                'webhookApiKey',
                'x-custom-signature',
            ],
        ],
    ],
]);
```

#### 3. Enable request/response logging

The feature is disabled by default. Enable it in each project that needs it. Add the paths that must not be logged
(health checks, for example) to `do_not_log_paths`.

```php
// config/packages/easy_request_response_logging.php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_request_response_logging' => [
        'enabled' => true,
        'do_not_log_paths' => ['/ping'],
    ],
]);
```

To enable the feature only in some environments, put this file in `config/packages/<env>/`.

#### 4. Send the log channel to a handler

Records are logged at `info` level to the `easy_request_response_logging` channel. Make sure a handler accepts this
channel and this level, otherwise nothing is written.

Configure a MonologBundle handler for this channel:

```php
// config/packages/monolog.php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'monolog' => [
        'handlers' => [
            'request_response' => [
                'type' => 'stream',
                'path' => 'php://stdout',
                'level' => 'info',
                'formatter' => 'easy_logging.formatter.json',
                'channels' => ['easy_request_response_logging'],
            ],
        ],
    ],
]);
```

With PHP-FPM, a record written to `stdout`/`stderr` which is longer than the `log_limit` pool setting (default 1024
bytes) is split into several lines, so a log collector cannot parse it as one JSON record. One record can contain both
bodies of up to `max_body_size` bytes each, plus headers. Set `log_limit` to a value bigger than the biggest record, or
decrease `max_body_size`.

#### 5. Check the result

Send a request to the application. One record is written for each request, with the `Request: "<METHOD> <path>" ->
<status code>` message and the `request`, `response`, `request_id` and `correlation_id` context keys. Make sure that
the sensitive values in path, headers, query and body are masked.

[1]: https://getcomposer.org/

[2]: docs/symfony/install.md

[3]: docs/laravel/install.md
