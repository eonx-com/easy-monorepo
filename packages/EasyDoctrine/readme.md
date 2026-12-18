---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Features

- **AwsRds**: connects to AWS RDS with IAM auth tokens and the RDS SSL certificate authority.
- **Common/Entity**: `TimestampableTrait` adds the created and updated timestamps to an entity. The entity must also implement `TimestampableInterface`.
- **Common/Function**: DQL functions `Cast`, `Contains` and `StringAgg`.
- **Common/Listener**: `TimestampableListener` adds the timestamp mapping to the entities that implement `TimestampableInterface`. The trait alone does nothing.
- **Common/Type**: DBAL types for Carbon dates, date-times with microseconds, integer numbers and JSONB.
- **DeepCopy**: a DeepCopy filter for initialised Doctrine collections.
- **EasyErrorHandler**: reports the exceptions that occur in a wrapped transaction.
- **EntityEvent**: dispatches entity created, updated and deleted events after a flush. Inside a transaction, the events wait until the outermost transaction commits. A rollback drops them. See [EntityManager Decorator](docs/doctrine/entity_manager_decorator.md).
- **Migration**: a migration factory, and migrations that know the environment or the expected connection.
- **SessionHandler**: `OrmSessionHandler` stores sessions with Doctrine ORM.
- **Laravel**: `EasyDoctrineServiceProvider` registers only the EasyErrorHandler listener (`WrapInTransactionExceptionListener`). The other modules are Symfony only. See [Install in Laravel](docs/laravel/install.md).

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-doctrine
```

[1]: https://getcomposer.org/
