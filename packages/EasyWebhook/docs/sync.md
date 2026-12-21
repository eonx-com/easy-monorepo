---eonx_docs---
title: 'Sending synchronously'
weight: 1007
---eonx_docs---

# Sending synchronously

By default, the EasyWebhook package will send webhooks asynchronously if possible. This logic can be changed for all
webhooks at the configuration level by setting `easy_webhook.async.enabled` (Symfony) or `easy-webhook.send_async`
(Laravel) to `false`.

It can also be changed for a specific webhook by setting the `$sendNow` property of a webhook via the `sendNow()` setter
method. See [Webhook class](webhook.md) for more information.

If async is disabled in the configuration, `SyncRetryMiddleware` retries a failed webhook synchronously when its
`maxAttempt` is greater than 1. If async is enabled and a webhook is sent with `sendNow()`, the package does not retry
it, so your application is responsible for retrying it if necessary.
