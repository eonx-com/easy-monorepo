---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Features

- **Command**: `ScheduleRunCommand` runs the due schedule entries.
- **DataCollector**: shows the schedule in the Symfony profiler.
- **Entry**: a schedule entry is a command with a cron expression.
- **Event**: `CommandExecutedEvent` occurs after a scheduled command runs.
- **Listener**: `CommandExecutedListener` clears the Doctrine entity managers after each scheduled command. It is off by default. To turn it on, set `clear_entity_manager_on_command_execution` to `true`.
- **Provider**: `ScheduleProviderInterface` adds entries to the schedule. See [Usage](docs/symfony/usage.md).
- **Runner**: `ScheduleRunner` runs the entries.
- **Schedule**: `Schedule` holds the entries.

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-schedule
```

[1]: https://getcomposer.org/
