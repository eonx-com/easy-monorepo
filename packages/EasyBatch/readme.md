---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Features

- **Common/Event**: events for created, completed and cancelled batches and batch items.
- **Common/Factory**: `BatchFactory` and `BatchItemFactory` create batches and batch items.
- **Common/Manager**: `BatchObjectManager` dispatches a batch, approves or cancels a batch object, and restores the state of a batch.
- **Doctrine**: stores batches and batch items with Doctrine DBAL.
- **Messenger**: processes batch items with Symfony Messenger middleware and message handlers.

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-batch
```

[1]: https://getcomposer.org/
