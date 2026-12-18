---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Features

- **Bugsnag**: tells Bugsnag to ignore the exceptions that the API Platform error builders handle. Set `easy_api_platform.easy_error_handler.report_exceptions_to_bugsnag` to `true` to report them.
- **Common/Filter**: `AdvancedSearchFilter` filters a collection by properties. It allows more than one search strategy for the same property.
- **Common/Listener**: `OutputSanitizerListener` replaces `<` and `>` with `&lt;` and `&gt;` in the JSON response of the main request. It is off by default (`output_sanitizer.enabled`), and it handles `application/json` responses only, not `application/ld+json`. `HttpKernelViewListener` returns paginated collections with `CustomPaginator`.
- **Common/Paginator**: `CustomPaginator` returns collections in a custom pagination format.
- **Common/StateProvider**: `ReadStateProvider` returns a 404 Not Found error when an operation reads data and finds no item.
- **EasyErrorHandler**: builds error responses for API Platform validation, deserialization and serializer exceptions. See [Validation errors](docs/validation.md).

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-api-platform
```

[1]: https://getcomposer.org/
