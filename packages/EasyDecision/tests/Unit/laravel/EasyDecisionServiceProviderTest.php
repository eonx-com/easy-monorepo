<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Laravel;

use EonX\EasyDecision\Decision\ConsensusDecision;
use EonX\EasyDecision\Factory\DecisionFactoryInterface;
use EonX\EasyDecision\Factory\ExpressionLanguageRuleFactoryInterface;
use EonX\EasyDecision\Laravel\EasyDecisionServiceProvider;
use EonX\EasyDecision\Tests\Stub\Rule\RestrictedRuleStub;
use Illuminate\Support\ServiceProvider;

final class EasyDecisionServiceProviderTest extends AbstractLaravelTestCase
{
    public function testItAddsRulesToDecisions(): void
    {
        $app = $this->getApplication([
            'rules' => ['some-expression-rule', 'some-restricted-rule'],
        ]);
        $app->instance(
            'some-expression-rule',
            $app->make(ExpressionLanguageRuleFactoryInterface::class)->create('value + 10')
        );
        $app->instance('some-restricted-rule', new RestrictedRuleStub('some-rule', 'some-restricted-decision', 0));
        $decisionFactory = $app->make(DecisionFactoryInterface::class);

        $output = $decisionFactory->createValueDecision('some-decision')
            ->make([
                'value' => 5,
            ]);
        $restrictedOutput = $decisionFactory->createValueDecision('some-restricted-decision')
            ->make([
                'value' => 5,
            ]);

        self::assertSame(15, $output);
        self::assertSame(0, $restrictedOutput);
    }

    public function testItCreatesDecisionByConfiguredName(): void
    {
        $app = $this->getApplication([
            'type_mapping' => [
                'some-decision' => ConsensusDecision::class,
            ],
        ]);

        $decision = $app->make(DecisionFactoryInterface::class)->createByName('some-decision');

        self::assertInstanceOf(ConsensusDecision::class, $decision);
        self::assertSame('some-decision', $decision->getName());
    }

    public function testItDoesNotSetExpressionLanguageWhenDisabled(): void
    {
        $app = $this->getApplication([
            'use_expression_language' => false,
        ]);

        $decision = $app->make(DecisionFactoryInterface::class)->createValueDecision();

        self::assertNull($decision->getExpressionLanguage());
    }

    public function testItPublishesTheConfigFile(): void
    {
        ServiceProvider::$publishes = [];

        $app = $this->getApplication();

        self::assertSame(
            [
                \dirname(__DIR__, 3) . '/laravel/config/easy-decision.php' => $app->basePath(
                    'config/easy-decision.php'
                ),
            ],
            ServiceProvider::pathsToPublish(EasyDecisionServiceProvider::class)
        );
    }

    public function testItSharesDecisionFactory(): void
    {
        $app = $this->getApplication();

        $decision = $app->make(DecisionFactoryInterface::class)->createValueDecision();

        self::assertSame([$decision], $app->make(DecisionFactoryInterface::class)->getConfiguredDecisions());
    }
}
