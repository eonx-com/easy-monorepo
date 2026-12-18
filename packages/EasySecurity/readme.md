---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

- Authentication using multiple strategies (Api Keys, JWTs, Basic, ...)
- Authorization using a hierarchy of Roles and Permissions
- All that with built-in multi-tenancies support
- Across different famous frameworks

This is what this package is all about!

<br>

### Dependencies

This package has dependencies on the following packages, please see their documentation directly:

- [EasyApiToken][1]

<br>

### Features

- **Authorization**: the authorization matrix of roles and permissions.
- **Common/Command**: lists the security context configurators.
- **Common/Configurator**: configures the security context from API tokens, JWTs, headers and API keys.
- **Common/Context**: `SecurityContext` holds the user, the provider, the token, the roles and the permissions.
- **Common/Resolver**: `SecurityContextResolver` gives the security context of the request.
- **EasyBugsnag**: adds the security context to Bugsnag reports. It is on by default. In Symfony, it needs `eonx-com/easy-bugsnag`, or set `easy_security.easy_bugsnag.enabled` to `false`.
- **SymfonySecurity**: Symfony Security integration: an authenticator, voters for roles, permissions and providers, a login form and the `WWW-Authenticate` header. See [Login form](docs/symfony/login_form.md) and [WWW-Authenticate header](docs/symfony/www_authenticate_header.md).
- **Laravel**: `EasySecurityServiceProvider` registers the package services in Laravel. See [Install in Laravel](docs/laravel/install.md).

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][3]:

```bash
$ composer require eonx-com/easy-security
```

[1]: https://packages.eonx.com/packages/easy-api-token/

[3]: https://getcomposer.org/
