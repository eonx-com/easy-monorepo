---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-async
```

With Symfony, EasyAsync Messenger middleware are enabled by default and can be toggled globally or per middleware:

```php
// config/packages/easy_async.php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_async' => [
        'messenger' => [
            'middleware' => [
                'enabled' => true,
                'doctrine_managers_sanity_check' => [
                    'enabled' => false,
                ],
                'doctrine_managers_clear' => [
                    'enabled' => true,
                ],
            ],
        ],
    ],
]);
```

[1]: https://getcomposer.org/
