---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

# Introduction

This EasyBugsnag package provides a simple drop-in implementation of [Bugsnag][1] in your favourite PHP frameworks or
plain PHP app.

::: tip
The only configuration required for the package is to set the Bugsnag Integration API Key for your project. See
[Configuration](docs/config.md) for more information.
:::

## Features

- **Common/Configurator**: configures the Bugsnag client: app name, AWS ECS Fargate data, runtime versions, sensitive data and session tracking. See [Configurators](docs/configurators.md).
- **Common/Factory**: `ClientFactory` creates the Bugsnag client. See [Client factory](docs/client-factory.md).
- **Common/Listener**: starts a Bugsnag session for each request and adds the Messenger worker data to Bugsnag reports. See [Worker information](docs/worker-info.md).
- **Common/Strategy**: `ShutdownStrategy` sends the queued reports to Bugsnag and clears the breadcrumbs when the app stops.
- **Common/Tracker**: `SessionTracker` sends sessions to Bugsnag. See [Session tracking](docs/session-tracking.md).
- **Doctrine**: adds the SQL queries to Bugsnag breadcrumbs. See [SQL logging](docs/sql-logging.md).
- **Laravel**: `EasyBugsnagServiceProvider` registers the package services in Laravel. See [Install](docs/install.md).

<br>

## Usage overview

Once installed in your PHP framework, this package will allow you to inject the Bugsnag client anywhere you like and
start notifying Bugsnag about your errors and exceptions.

For example:

```php
// src/Exception/Handler.php

namespace App\Exception;

use Bugsnag\Client;

final class ExceptionHandler
{
    /**
     * @var \Bugsnag\Client
     */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function report(\Throwable $throwable): void
    {
        // Notify Bugsnag of your throwable
        $this->client->notifyException($throwable);
    }
}
```

### Client factory

The core functionality of the EasyBugsnag package is to create a Bugsnag client instance and make it available to your
application, so you can focus on notifying your errors/exceptions instead of the boilerplate Bugsnag setup. It uses a
**client factory** to do this. For more information, see [Client factory](docs/client-factory.md).

### Configurators

The client factory allows you to set a collection of **client configurators**. Once the client has been instantiated,
the client factory will loop through the configurators, providing them the client instance to be configured. See
[Client configurators](docs/configurators.md) for more information.

### Session tracking

Bugsnag can track the number of **sessions** that happen in your application, which enables Bugsnag to provide stability
scores for comparison across releases of your application. You can enable and configure session tracking for
EasyBugsnag. See [Session tracking](docs/session-tracking.md) for more information.

### Worker information

For Symfony applications, you can include information about the worker as metadata in Bugsnag reports. See
[Worker information](docs/worker-info.md) for more information.

### AWS information

You can include information about the AWS ECS Fargate task as metadata in Bugsnag reports. See
[AWS information](docs/aws.md) for more information.

### SQL query logging

The EasyBugsnag package provides support for logging of SQL queries for Bugsnag. See [SQL query logging](docs/sql-logging.md)
for more information.

[1]: https://docs.bugsnag.com/platforms/php/other/
