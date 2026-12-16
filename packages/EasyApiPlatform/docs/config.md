---eonx_docs---
title: Configuration
weight: 1001
---eonx_docs---

# Configuration

To customize the EasyApiPlatform package for your Symfony application, you can use a configuration file.

## Configuration files

For Symfony applications, the EasyApiPlatform configuration file can be written in YAML, XML, or PHP format. It should be placed under the `config/packages` directory with a name like `easy_api_platform.<format>`. The root node of the configuration
must be named `easy_api_platform`.

## Configuration options

The following configuration options are available:

- `advanced_search_filter`: Configures options for the `\EonX\EasyApiPlatform\Common\Filter\AdvancedSearchFilter` class.
    - `iri_fields`: An array of fields to be treated as IRIs. Defaults to `[]`.
- `custom_paginator`:
    - `enabled`: Whether to enable the custom paginator. Defaults to `true`.
- `reject_existing_resources_in_nested_input`:
    - `enabled`: Whether to reject a reference to an existing record in nested input. Defaults to `false`.
      See [Existing resources in nested input](#existing-resources-in-nested-input).
    - `ignored_resources`: An array of API resource classes that nested input can still reference by `id`, `@id` or
      IRI. Subclasses of a listed class are ignored too. A listed interface ignores all classes that implement it.
      Defaults to `[]`.

## Existing resources in nested input

API Platform can use an existing record when the request body references it in a property with a writable link
(a nested document):

- An object with `id` (or `@id` in JSON-LD). API Platform loads the record, writes the request fields over it and
  attaches it to the new parent.
- A string IRI, for example `"/order-items/1"`. API Platform loads the record and attaches it to the new parent.

API Platform does not check who owns the record. In a multi-tenant API a client can take a record of another tenant,
change it and read it in the response. Property `security`, `securityPostDenormalize` and validators do not prevent
this: the first does not check the items, and the others run after the parent setter (for example `addItem()`) has
already moved the record.

Enable `reject_existing_resources_in_nested_input` to reject these references. The
`EonX\EasyApiPlatform\Common\Denormalizer\NestedResourceInputDenormalizer` denormalizer then runs before the API
Platform denormalizers and the client gets a `400` error. With the EasyErrorHandler integration enabled, the response
lists the field path of the rejected reference:

```json
{
    "violations": {
        "items[0]": ["This value should be of type array."]
    }
}
```

The denormalizer checks the nested values of the request body: each nested document, and each string in a place
where the serializer expects an API resource. It does not check the root of the body. The serializer calls the
denormalizer for each nested value, and the denormalizer checks only the value of that call. It does not read the
request body itself, so name converters, `#[SerializedName]`, `#[SerializedPath]` and discriminator maps work as the
serializer applies them. The response can have one violation for each rejected reference (for example `items[0].id`
and `mainItem.id`).

The denormalizer:

- Rejects `id` in a nested document of an API resource (input formats other than JSON-LD), except when API Platform
  populates an existing record there (`object_to_populate` is set, for example on `PATCH` with
  `deep_object_to_populate`).
- With API Platform 4.4 and `symfony/serializer` 7.4.24 or 8.1.12, API Platform does not populate nested records with
  `deep_object_to_populate`: it loads them by `id` or `@id`. So on `PATCH` the denormalizer rejects `id` and `@id`
  also in a nested document of the record that the parent already has. Other versions of `symfony/serializer` and
  API Platform 5 populate these records.
- Rejects `@id` in a nested document of an API resource (JSON-LD input), except when it is the IRI of the record that
  API Platform populates there, or of an item of the populated collection. With `deep_object_to_populate`, the
  JSON-LD denormalizer of API Platform replaces the populated record with the record of `@id`, so a client could
  otherwise swap in another record. The IRI must be the relative path that API Platform generates for the default
  `Get` operation of the record, for example `"/order-items/1"`. The IRI of another `Get` operation of the same
  record is rejected.
- Rejects a string (an IRI) in a property with a writable link to an API resource, and a string item in such a
  collection. This applies to the properties of an API resource, of an input DTO (`input` of the operation) and of
  nested objects that are not API resources, at any depth.
- API Platform gives a writable link to each collection property of a class that is not an API resource, so in an
  input DTO a property with type `App\ApiResource\Product[]` rejects `["/products/1"]`. To accept IRIs there, add the
  resource class to `ignored_resources`. With API Platform 5, `#[ApiProperty(writableLink: false)]` on the property
  also works. API Platform 4.4 ignores this setting on collection properties of an input DTO.
- Does not know which class of a discriminator map (`#[DiscriminatorMap]`) the serializer fills. It reads the property
  from the declared class, from each class of the map (nested maps included) and from the class of
  `object_to_populate`. If the property has a writable link in one of these classes, the string is rejected. Do not
  use one property name for a writable link in one class of a map and for a plain IRI reference in another class.
- Rejects a string when it cannot find the property that holds it, for example when a custom denormalizer fills an
  object in the middle of the body and calls the serializer for the values of that object. It also rejects the
  string when a custom property metadata factory finds no metadata of the property in any of the checked classes.
- Rejects the IRI before API Platform loads the record when `ignored_resources` is empty, so an existing and a
  missing record get the same error and a client cannot find out which identifiers exist. When `ignored_resources`
  is not empty, API Platform loads the record first and the class of the loaded record decides (see below). Then a
  missing record gets the error of API Platform.
- Reads the writable link with the serialization groups that API Platform uses for the property, including the groups
  of `#[Context(denormalizationContext: ...)]` on the property.
- Does not check properties without a writable link, so a plain IRI reference (for example
  `"currency": "/currencies/1"`) still works.
- Does not check the resources in `ignored_resources`: neither `id` and `@id` in their input nor IRIs that reference
  them. For an IRI, the class of the loaded record decides, so an IRI is accepted in a property typed with an
  interface when the loaded record is in `ignored_resources`. For a nested document, the type of the property
  decides. In a property with a union type, an IRI of a class that is not in `ignored_resources` is rejected.

The denormalizer does not check:

- The root of the request body: `id` and `@id` of the document itself, also when the `input` of the operation is
  another API resource, and a body that is a string (an IRI). API Platform rejects a root `id` and `@id` on `POST`,
  unless the operation sets `api_allow_update` to accept them. On an operation with an item URI (for example
  `PUT /orders/1`), API Platform loads the record of a root `id` itself.
- Properties that only a subclass has, when the serializer does not know the subclass (Doctrine inheritance without
  `#[DiscriminatorMap]` of the serializer) and API Platform loads the record itself after the check. This applies to
  `PUT`, and to a nested document with `id` of a resource in `ignored_resources`. `PATCH` is checked.
- Values in an object that is not an API resource, in data that the application denormalizes outside an API Platform
  operation (for example `#[MapRequestPayload]` in a custom controller). The check starts at the first document of
  an API resource in such data and applies to the nested values of that document.
- JSON:API relationships. In JSON:API a relationship is always a reference, not a nested document.
- Query and header parameters that load resources (`IriConverterParameterProvider`).

A request that must reference an existing record needs a property without a writable link (a plain IRI reference).
If the application checks the owner of such records itself, add their resource class to `ignored_resources`:

```php
// config/packages/easy_api_platform.php
namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use App\ApiResource\Tag;

return App::config([
    'easy_api_platform' => [
        'reject_existing_resources_in_nested_input' => [
            'ignored_resources' => [Tag::class],
        ],
    ],
]);
```

## Example configuration file

Here's an example of a configuration file named `easy_api_platform.php` for Symfony:

```php
// config/packages/easy_api_platform.php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_api_platform' => [
        'advanced_search_filter' => [
            'iri_fields' => ['entityId'],
        ],
        'reject_existing_resources_in_nested_input' => true,
    ],
]);
```

With this configuration, you can tailor the behavior of EasyApiPlatform to suit your specific requirements in your Symfony project. Feel free to experiment and adjust the settings as needed.
