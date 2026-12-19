---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

# Introduction

The **EasyErrorHandler** package allows you to easily build informative HTTP responses and reports in response to
exceptions in your applications.

Using the EasyErrorHandler package, you can:

- Define a common structure for exceptions
- Generate consistent error responses for unhandled exceptions within your code
- Report exceptions to the main logging channel of your application (by default) or to custom destinations
- Automatically notify Bugsnag based on the log level of the exception (by default, if used with [easy-bugsnag][1])

## Features

- **Bugsnag**: reports errors to Bugsnag. It is on by default. In Symfony, it needs `eonx-com/easy-bugsnag`, or set `easy_error_handler.bugsnag.enabled` to `false`. See [Reporters](docs/reporters.md).
- **Common/Builder**: builds the parts of an error response. See [Response builders](docs/response-builders.md).
- **Common/ErrorHandler**: `ErrorHandler` renders and reports exceptions. See [Error handler](docs/error-handler.md).
- **Common/Exception**: base exceptions to extend in your app. See [Exceptions](docs/exceptions.md).
- **Common/Reporter**: `LoggerErrorReporter` reports errors to a logger. See [Reporters](docs/reporters.md).
- **Common/Translator**: translates the error messages. See [Translations](docs/translations.md).
- **EasyWebhook**: reports webhooks that failed for the last time.
- **ErrorCodes**: analyses the error codes of an enum or an interface. See [Error codes analyzing](docs/error-codes-analyzing.md).
- **Messenger**: reports failed Messenger worker messages.
- **Laravel**: `EasyErrorHandlerServiceProvider` registers the package services in Laravel. See [Install](docs/install.md).

<br>

## Usage overview

The package will work with any PHP exception, but it provides several tailored **[Exceptions](docs/exceptions.md)** for
common error conditions, e.g. 404 Not Found errors.

The **[ErrorHandler](docs/error-handler.md)** provides the main methods to build HTTP responses for exceptions and to report
on exceptions (e.g. logging).

HTTP responses are built with **[error response builders](docs/response-builders.md)**. These builders progressively build
the response body, status code and headers. You can implement your own error response builders. The HTTP response body
is formatted as JSON by default, but you can implement your own formatter (see [Response format](docs/response-format.md)).

**[Error reporters](docs/reporters.md)** report on exceptions. The default error reporter logs to the main logging channel of
your application, but you can implement custom error reporters, e.g. to send email.

[1]: https://packages.eonx.com/packages/easy-bugsnag/
