---eonx_docs---
title: Symfony
weight: 1000
is_section: true
section_icon: fab fa-symfony
---eonx_docs---

### Register Bundle

If you're using [Symfony Flex][1], this step has been done automatically for you. If not, you can register the bundle
yourself:

```php
// config/bundles.php

return [
    // Other bundles ...

    EonX\EasyNotification\Bundle\EasyNotificationBundle::class => ['all' => true],
];
```

<br>

### Configuration

Set the API URL of the EonX Notification service your application is working with. Without `api_url`, the package
uses `https://api.notification.eonx.com`.

```php
// config/packages/easy_notification.php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_notification' => [
        'api_url' => env('EONX_NOTIFICATION_API_URL'),
        'config_expires_after' => 500, // Number of seconds
    ],
]);
```

[1]: https://symfony.com/doc/current/setup/flex.html
