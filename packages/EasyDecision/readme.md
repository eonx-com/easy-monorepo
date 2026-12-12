---eonx_docs---
title: Introduction
weight: 0
---eonx_docs---

### Features

- **Configurator**: changes a decision before it runs. It adds rules, or sets the default output, the expression language or the name.
- **Context**: holds the original input and the rule outputs of a decision. A rule can stop the propagation.
- **DataCollector**: shows the decisions in the Symfony profiler.
- **Decision**: decision types: affirmative, consensus, unanimous and value.
- **ExpressionFunction**: functions that you add to the expression language.
- **ExpressionLanguage**: evaluates and validates the expressions of rules. You can add and remove functions.
- **Factory**: creates decisions, the expression language and expression language rules.
- **Helper**: `IfConditionForValueHelper` builds if/then/else values for value decisions.
- **Middleware**: `ResetDecisionMiddleware` resets the decision factory before a worker handles a message.
- **Provider**: gives the rules, the decision config mapping and the value expression functions.
- **Rule**: rule interfaces and `ExpressionLanguageRule`.
- **Laravel**: `EasyDecisionServiceProvider` registers the package services in Laravel. See [Install in Laravel](docs/laravel/install.md).

<br>

### Require package (Composer)

The recommended way to install this package is to use [Composer][1]:

```bash
$ composer require eonx-com/easy-decision
```

[1]: https://getcomposer.org/
