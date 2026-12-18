<?php
declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Decision Rules
    |--------------------------------------------------------------------------
    |
    | Here you will define the rules that are added to your decisions. Each entry
    | is a class name or a service id, resolved from the container. A rule must
    | implement one of:
    |       \EonX\EasyDecision\Rule\RuleInterface
    |       \EonX\EasyDecision\Rule\RestrictedRuleInterface
    |
    | A rule is added to every decision. A restricted rule is added only to the
    | decisions for which its supportsDecision() method returns true. Resolved
    | objects that do not implement RuleInterface are ignored.
    |
    | Example:
    |
    | \App\Decisions\Rules\MyRestrictedRuleForDecisionA::class
    | \App\Decisions\Rules\MyRuleForAnyDecision::class
    |
    */
    'rules' => [],

    /*
    |--------------------------------------------------------------------------
    | Decision type mapping
    |--------------------------------------------------------------------------
    |
    | Here you will map decision names to decision classes, to be able to use
    | \EonX\EasyDecision\Factory\DecisionFactoryInterface::createByName
    |
    | Example:
    |
    | 'my-decision' => \EonX\EasyDecision\Decision\UnanimousDecision::class
    |
    */
    'type_mapping' => [],

    /*
    |--------------------------------------------------------------------------
    | Use Expression Language
    |--------------------------------------------------------------------------
    |
    | When true, ExpressionLanguage is set on each decision that does not already
    | have one.
    | Default: true.
    |
    */
    'use_expression_language' => true,
];
