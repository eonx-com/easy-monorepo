---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Features

- **Common/Event**: `HttpRequestSentEvent` holds the data of a sent request and its response. See [Events](docs/events.md).
- **Common/HttpClient**: `WithEventsHttpClient` dispatches an event for each request. See [Events](docs/events.md).
- **EasyBugsnag**: adds the sent requests to Bugsnag breadcrumbs. It is on by default. In Symfony, it needs `eonx-com/easy-bugsnag`, or set `easy_http_client.easy_bugsnag.enabled` to `false`.
- **Messenger**: an Amazon SQS transport factory that uses your HTTP client.
- **PsrLogger**: logs the sent requests with a PSR logger.
- **Laravel**: `EasyHttpClientServiceProvider` registers the package services in Laravel. See [Install in Laravel](docs/laravel/install.md).

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-http-client
```

[1]: https://getcomposer.org/
