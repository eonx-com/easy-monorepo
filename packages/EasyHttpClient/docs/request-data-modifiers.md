---eonx_docs---
title: Request data modifiers
weight: 2
---eonx_docs---

### Request data modifiers

A request data modifier (`EonX\EasyHttpClient\Common\Modifier\RequestDataModifierInterface`) changes the method, URL
or options of a request before `WithEventsHttpClient` sends it.

### Turn the modifiers on or off

The `modifiers.enabled` config turns the modifiers on or off for every request. Its default is `true`.

The `easy_http_client.allowed_request_data_enabled` request option turns the modifiers on or off for one request. When
the request option is set, it wins over the config:

| Request option | `modifiers.enabled` config | Modifiers run |
| --- | --- | --- |
| not set | `true` or not set | yes |
| not set | `false` | no |
| `true` | `false` | yes |
| `false` | `true` or not set | no |

```php
use EonX\EasyHttpClient\Common\Enum\HttpOption;

$response = $httpClient->request('POST', 'https://example.com/messages', [
    'json' => $payload,
    HttpOption::RequestDataModifiersEnabled->value => false,
]);
```

When the modifiers are off, all of them are skipped. This includes the EasyRequestId modifier, so the request is sent
without the correlation ID and request ID headers (`X-CORRELATION-ID` and `X-REQUEST-ID` by default).

Do not pass the option to `withOptions()`: it is read for each request only, and the decorated client rejects it as
an unsupported option. A test with `MockHttpClient` does not show this error, because `MockHttpClient` accepts the
option.
