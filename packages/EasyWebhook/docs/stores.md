---eonx_docs---
title: 'Stores'
weight: 1005
---eonx_docs---

# Stores

The EasyWebhook package allows you to store webhooks and webhook results within the persisting layer of your choice.
Different stores can be used for webhooks and webhook results.

You can implement your own stores, but the package comes with three store options out of the box: null store, array
store and Doctrine DBAL store.

To set the **webhook store**, set the `EonX\EasyWebhook\Common\Store\StoreInterface` service to be one of:

- `EonX\EasyWebhook\Common\Store\NullStore`: Webhooks are not stored. This is the default store option for webhooks.
- `EonX\EasyWebhook\Common\Store\ArrayStore`: Webhooks are stored in an array in memory. Note that the array store will not
  persist beyond the life of your application.
- `EonX\EasyWebhook\Doctrine\Store\DoctrineDbalStore`: Webhooks are stored in a database accessed through Doctrine DBAL. Provide
  a `Doctrine\DBAL\Connection` connection and an optional table name (the default table name is `easy_webhooks`).
- Your own webhook store implementation.

To set the **webhook results store**, set the `EonX\EasyWebhook\Common\Store\ResultStoreInterface` service to be
one of:

- `EonX\EasyWebhook\Common\Store\NullResultStore`: Webhook results are not stored. This is the default store option for
  webhook results.
- `EonX\EasyWebhook\Common\Store\ArrayResultStore`: Webhook results are stored in an array in memory. Note that the array
  store will not persist beyond the life of your application.
- `EonX\EasyWebhook\Doctrine\Store\DoctrineDbalResultStore`: Webhook results are stored in a database accessed through Doctrine
  DBAL. Provide a `Doctrine\DBAL\Connection` connection and an optional table name (the default table name is
  `easy_webhook_results`).
- Your own webhook results store implementation.

## Doctrine DBAL tables

The Doctrine DBAL stores need two tables: `easy_webhooks` and `easy_webhook_results`.
`EonX\EasyWebhook\Doctrine\Provider\DoctrineDbalStatementProvider` gives the SQL statements that create and drop these
tables, for the platform of your database connection. The Symfony bundle and the Laravel service provider also register
it as a service, with the default table names.

### Create and drop the tables

Run the statements in a database migration. This example uses Doctrine Migrations:

```php
<?php
declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use EonX\EasyWebhook\Doctrine\Provider\DoctrineDbalStatementProvider;

final class Version20260101000000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        foreach ($this->getStatementProvider()->migrateStatements() as $statement) {
            $this->addSql($statement);
        }
    }

    public function down(Schema $schema): void
    {
        foreach ($this->getStatementProvider()->rollbackStatements() as $statement) {
            $this->addSql($statement);
        }
    }

    private function getStatementProvider(): DoctrineDbalStatementProvider
    {
        return new DoctrineDbalStatementProvider($this->connection);
    }
}
```

The provider always gives the statements for the current version of the package. If a later version adds a column, a
new database gets this column from this migration, and a follow-up migration that adds the same column fails. To keep
the migration fixed, copy the generated statements into it.

The provider uses the default table names. If your stores use other table names, give the same names to the
constructor: `new DoctrineDbalStatementProvider($connection, 'webhooks', 'webhook_results')`.

### Add columns

To add columns to a table, give a callable to `extendWebhooksTable()` or `extendWebhookResultsTable()`. The callable
gets the `Doctrine\DBAL\Schema\Table` object and returns the changed table.

`DoctrineDbalStore` writes each `extra()` key of a webhook to the column with the same name, and reads these columns
back into `extra()`. `DoctrineDbalResultStore` never fills custom columns, so make them nullable or give them a default
value.

This example adds a nullable `tenant` column to the webhooks table, with Doctrine DBAL 4.3 or later:

```php
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use EonX\EasyWebhook\Doctrine\Provider\DoctrineDbalStatementProvider;

$statementProvider = new DoctrineDbalStatementProvider($connection)
    ->extendWebhooksTable(static fn (Table $table): Table => $table->edit()
        ->addColumn(
            Column::editor()
                ->setUnquotedName('tenant')
                ->setTypeName(Types::STRING)
                ->setLength(20)
                ->setNotNull(false)
                ->create()
        )
        ->create());
```

With Doctrine DBAL 3.8 to 4.2, `Table::edit()` does not exist. Change the table in place instead and return it.
Doctrine DBAL 4.5 deprecates this way:

```php
$statementProvider = new DoctrineDbalStatementProvider($connection)
    ->extendWebhooksTable(static function (Table $table): Table {
        $table->addColumn('tenant', Types::STRING, ['length' => 20, 'notnull' => false]);

        return $table;
    });
```

## DataCleaner

In case the webhooks and/or webhook results contain sensitive data, it is possible to remove it before persisting them.
To do so, create your own implementation of `EonX\EasyWebhook\Common\Cleaner\DataCleanerInterface` and replace the
existing service into your service container.

This interface defines a single method `cleanUpData(array $data): array`, it will receive the formatted data that you
can modify as desired and return it.

::: info
Because the data given to `cleanUpData` is formatted, any array will be represented as JSON string.
:::
