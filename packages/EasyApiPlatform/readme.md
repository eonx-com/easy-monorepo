---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Features

- **Bugsnag**: tells Bugsnag to ignore the exceptions that the API Platform error builders handle. Set `report_exceptions_to_bugsnag` to `true` to report them.
- **Common/Filter**: `AdvancedSearchFilter` filters a collection by properties. It allows more than one search strategy for the same property.
- **Common/Paginator**: `CustomPaginator` returns collections in a custom pagination format.
- **EasyErrorHandler**: builds error responses for API Platform validation, deserialization and serializer exceptions. See [Validation errors](docs/validation.md).

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-api-platform
```

[1]: https://getcomposer.org/
