---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Features

- **AwsCloudHsm**: encrypts and hashes data with AWS CloudHSM.
- **Common/Encryptor**: `Encryptor` encrypts and decrypts strings with a named key.
- **Common/Resolver**: resolves the encryption keys.
- **Encryptable**: encrypts the fields marked with `#[EncryptableField]` on entities that implement `EncryptableInterface`. It also stores hashes of the values for search.

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-encryption
```

[1]: https://getcomposer.org/

Integration with Symfony
------------------------
Read the [Symfony integration documentation](docs/symfony/install.md) to learn how to integrate the package with Symfony.
