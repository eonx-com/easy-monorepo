---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

# Introduction

The **EasyWebhook** package allows you to implement flexible, configurable webhook functionality in your projects. A
**webhook** is a mechanism for sending HTTP requests to URLs, typically with information about an event that has
occurred in your application.

Using the EasyWebhook package, you can:

- Configure webhooks
- Send webhooks as HTTP requests to URLs and retry them if they fail
- Send webhooks synchronously or asynchronously
- Receive webhook responses
- Persist webhooks and results into a store of your choice
- Dispatch events upon success or failure of webhooks

## Features

- **Common/Client**: `WebhookClient` sends webhooks. See [Webhook client](docs/webhook-client.md).
- **Common/Command**: `SendDueWebhooksCommand` sends the webhooks that are due. See [Console](docs/console.md).
- **Common/Entity**: `Webhook` and `WebhookResult`. See [Webhook](docs/webhook.md) and [Webhook result](docs/webhook-result.md).
- **Common/Event**: events for successful, failed and final failed webhooks. See [Events](docs/events.md).
- **Common/HttpClient**: blocks requests to private hosts (SSRF protection) and limits the requests. A response over 1 MiB fails. Both are on by default. See [Configuration](docs/config.md).
- **Common/Middleware**: the middleware stack that sends a webhook. See [Middleware](docs/middleware.md).
- **Common/Signer**: `Rs256WebhookSigner` signs webhooks with HMAC-SHA256, not RS256. Signing is off by default. See [Middleware](docs/middleware.md).
- **Common/Store**: stores webhooks and their results. See [Stores](docs/stores.md).
- **Common/Strategy**: `MultiplierWebhookRetryStrategy` decides if the client can retry a webhook and how long to wait before the retry. See [Retry strategies](docs/retry-strategies.md).
- **Doctrine**: stores webhooks and results with Doctrine DBAL. See [Stores](docs/stores.md).
- **DynamoDb**: stores webhooks and results in DynamoDB. See [Stores](docs/stores.md).
- **Messenger**: sends webhooks asynchronously with Symfony Messenger.
- **Laravel**: `EasyWebhookServiceProvider` registers the package services in Laravel.

<br>

## Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-webhook
```

## Usage overview

The **[Webhook class](docs/webhook.md)** defines the configuration for a webhook, e.g. the URL to send webhook HTTP requests.

The **[WebhookClient class](docs/webhook-client.md)** triggers the processing of the stack of middleware that applies to the
webhook.

The **middleware stack** is the workhorse of the EasyWebhook package. Each middleware in the stack is responsible for a
distinct part of the webhook processing, including:

- Sending webhooks as HTTP requests.
- Getting the responses of the HTTP requests, using the **[WebhookResult class](docs/webhook-result.md)** class to hold the
  responses.
- Retrying webhooks if necessary. The EasyWebhook package has a default retry strategy but you can implement your own.
  See [Retry strategies](docs/retry-strategies.md) for more information.
- Persisting webhooks and their responses in stores. You can implement your own stores, but the EasyWebhook package
  comes with four store options out of the box: null store, array store, Doctrine DBAL store and DynamoDB store. See
  [Stores](docs/stores.md) for more information.
- Dispatching events upon success or failure of webhooks. See [Events](docs/events.md) for more information.

See [Middleware](docs/middleware.md) for detailed information about middleware, including how to implement custom middleware.

By default, webhooks are sent asynchronously, but you can configure a webhook to be sent synchronously. See
[Sending synchronously](docs/sync.md) for more information.

Webhooks can be configured to be sent after a particular date and time. You can run the
`easy-webhooks:send-due-webhooks` console command in a cron job to send due webhooks. See [Console](docs/console.md) for more
information.

Global settings for the EasyWebhook package can be configured via a configuration file in your application. See
[Configuration](docs/config.md) for more information.

[1]: https://getcomposer.org/
