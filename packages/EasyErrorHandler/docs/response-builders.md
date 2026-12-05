---eonx_docs---
title: 'Error response builders'
weight: 1005
---eonx_docs---

# Error response builders

The **error response builders** are used by the ErrorHandler's `render()` method to build the HTTP error response. See
[ErrorHandler](error-handler.md).

The error response builders implement `EonX\EasyErrorHandler\Common\Builder\ErrorResponseBuilderInterface`, which defines
the following methods:

- `buildData()`: provides `$data`, an array of raw data which will be encoded to generate the HTTP response body
- `buildHeaders()`: provides `$headers`, an array of headers to set on the generated HTTP response
- `buildStatusCode()`: provides `$statusCode`, the status code of the generated HTTP response

The ErrorHandler loops through the provided error response builders and calls the methods above on each one.

Error response builders are provided to the ErrorHandler via implementations of
`EonX\EasyErrorHandler\Common\Provider\ErrorResponseBuilderProviderInterface`.

## Default builders

The following set of error response builders are provided to the ErrorHandler by default:

- **CodeErrorResponseBuilder**: Adds the exception code to the response body.
- **ExtendedExceptionErrorResponseBuilder**: Adds extended exception information to the response body, including the following:
    - class
    - file
    - line
    - message
    - trace
- **StatusCodeErrorResponseBuilder**: Sets the HTTP response status code to the exception's `$statusCode` property. For example, it
  would set the status code to 404 for a NotFoundException.
- **SubCodeErrorResponseBuilder**: Adds the exception sub-code to the response body.
- **TimeErrorResponseBuilder**: Adds a timestamp to the response body.
- **UserMessageErrorResponseBuilder**: Adds the exception's user-friendly message to the response body.
- **ViolationsErrorResponseBuilder**: Adds violations information to the response body if the exception implements
  `EonX\EasyErrorHandler\Common\Exception\WithErrorListExceptionInterface` (such as
  [ValidationException](exceptions.md))
- **HttpExceptionErrorResponseBuilder**: For HTTP exceptions in Symfony applications (i.e. exceptions that implement
  `Symfony\Component\HttpKernel\Exception\HttpExceptionInterface`), sets the message in the response body to the
  exception's `$message` property and the HTTP response status code to the exception's `$statusCode` property.
- **MessageErrorResponseBuilder**: For the exception classes listed in the `exception_to_message` option
  (`easy_error_handler.exception_to_message` in Symfony, `easy-error-handler.exception_to_message` in Laravel), sets
  the message in the response body to the translated message of the option. For other exceptions, it keeps the
  message that is already in the response body.

## Custom builders

You can create your own custom error response builders and provide them to the ErrorHandler.

Create your own custom error response builders by implementing
`EonX\EasyErrorHandler\Common\Builder\ErrorResponseBuilderInterface`.

Provide your error response builders to the ErrorHandler by using
`EonX\EasyErrorHandler\Common\Provider\ErrorResponseBuilderProviderInterface`. This interface defines the `getBuilders()`
method which returns a collection of your `EonX\EasyErrorHandler\Common\Builder\ErrorResponseBuilderInterface`
implementations. The ErrorHandler accepts a collection of all error response builder providers via its constructor.

For example, to provide an error response builder (here the built-in `StatusCodeErrorResponseBuilder`) to the
ErrorHandler, create a builder provider implementing `EonX\EasyErrorHandler\Common\Provider\ErrorResponseBuilderProviderInterface`:

```php
// src/Exception/Response/MyStatusCodeBuilderProvider.php

namespace App\Exception\Response;

use EonX\EasyErrorHandler\Common\Builder\StatusCodeErrorResponseBuilder;
use EonX\EasyErrorHandler\Common\Provider\ErrorResponseBuilderProviderInterface;

final class MyStatusCodeBuilderProvider implements ErrorResponseBuilderProviderInterface
{
    /**
     * @return iterable<\EonX\EasyErrorHandler\Common\Builder\ErrorResponseBuilderInterface>
     */
     public function getBuilders(): iterable
    {
        // Return the built-in status code builder, but don't hesitate to create your own!
        yield new StatusCodeErrorResponseBuilder();
    }
}
```
