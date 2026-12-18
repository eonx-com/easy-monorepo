---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Features

- **Common/Event**: events for created, completed and cancelled batches and batch items.
- **Common/Factory**: `BatchFactory` and `BatchItemFactory` create batches and batch items.
- **Common/Manager**: `BatchObjectManager` dispatches a batch, approves or cancels a batch object, and restores the state of a batch.
- **Common/Processor**: `BatchItemProcessor` runs the work of a batch item and saves its status. `BatchProcessor` updates the batch from the state of its items.
- **Common/Signer**: `HmacMessageSigner` signs the batch messages, and `MessageSerializer` checks the signature. The `allow_unsigned_messages` option is required: it has no default. `signing_secret` defaults to `kernel.secret`.
- **Doctrine**: stores batches and batch items with Doctrine DBAL.
- **Messenger**: processes batch items with Symfony Messenger middleware and message handlers.

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-batch
```

[1]: https://getcomposer.org/
