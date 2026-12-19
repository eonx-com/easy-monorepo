---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

# Introduction

The **EasySwoole** package helps running your app with [Open Swoole][1].

## Features

- **Caching**: a cache adapter that uses a Swoole table, and an app cache warm-up.
- **Common/Checker**: checks the app state after a request. `RequestLimitsChecker` sets a request limit for each worker.
- **Common/Initializer**: initialises the app state.
- **Common/Listener**: Symfony event listeners. They initialise, check and reset the app state, write the access log, set the trusted proxies, run allowed static PHP files and handle `swoole_dd()`.
- **Common/Resetter**: resets the app state between requests.
- **Common/Runner**: `EasySwooleRunner` starts the Swoole HTTP server and sends each request to your app. It stops the worker when the app state is compromised.
- **Common/Runtime**: `EasySwooleRuntime` runs your app with Swoole through the Symfony Runtime.
- **Doctrine**: a coroutine PDO connection pool, checks and resets of the Doctrine managers, and a database session handler.
- **EasyAdmin**: adds the EasyAdmin context to the Twig globals.
- **EasyBatch**: resets the batch processor.
- **EasyBugsnag**: adds the Swoole worker ID to Bugsnag reports.
- **EasyEncryption**: initialises the AWS CloudHSM encryptor when a worker starts.
- **EasyLogging**: adds the Swoole worker ID to log records.
- **EasySchedule**: runs EasySchedule with Swoole.
- **Logging**: a Monolog logger factory, an access log formatter and the `swoole_dump()` and `swoole_dd()` debug functions.

<br>

## Require package (Composer)

The recommended way to install this package is to use [Composer][2]:

```bash
$ composer require eonx-com/easy-swoole
```

[1]: https://openswoole.com/
[2]: https://getcomposer.org/
