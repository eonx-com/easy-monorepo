---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Features

- **Common/Clock**: `CarbonClock` is a clock that uses Carbon.
- **Common/Trait**: assertion traits for arrays, exceptions, Messenger and database entities. `PrivatePropertyAccessTrait` reads and sets private properties. See [Messenger assertions](docs/messenger_assertions.md).
- **Coverage**: `CheckCoverageCommand` checks the code coverage of a report.
- **EasyErrorHandler**: an error handler stub and error handler assertions.
- **EasyEventDispatcher**: an event dispatcher stub.
- **Faker**: Faker providers for unique groups and ABNs. See [Faker unique group provider](docs/faker_unique_group_provider.md).
- **HttpClient**: test responses and traits for HTTP client tests. See [Arrange HTTP client](docs/arrange_http_client.md).
- **InvalidData**: makes invalid data for validation tests.
- **Mailer**: assertions for queued emails.
- **Messenger**: an in-memory persistent Messenger transport.
- **Monolog**: collects log records for assertions. See [Assert logs](docs/assert_logs.md).
- **PhpUnit**: a PHPUnit extension with test subscribers.

<br>

### Require package (Composer)

We recommend to use [Composer][1] to manage your dependencies. You can require this package as follows:

```bash
$ composer require --dev eonx-com/easy-test
```

<br>

### Check coverage

This package provides you with a console command to check your code coverage against a limit you define. If the coverage
is lower than your limit the command fails.

This console command expect the path of a file containing the coverage output.

```bash
vendor/bin/easy-test easy-test:check-coverage --coverage=90 <path_to_coverage_output_file>
```

[1]: https://getcomposer.org/
