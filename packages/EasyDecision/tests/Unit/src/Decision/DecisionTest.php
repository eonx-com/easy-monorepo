<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Decision;

use EonX\EasyDecision\Decision\AffirmativeDecision;
use EonX\EasyDecision\Decision\ConsensusDecision;
use EonX\EasyDecision\Decision\DecisionInterface;
use EonX\EasyDecision\Decision\UnanimousDecision;
use EonX\EasyDecision\Decision\ValueDecision;
use EonX\EasyDecision\Exception\UnableToMakeDecisionException;
use EonX\EasyDecision\ExpressionFunction\ExpressionFunction;
use EonX\EasyDecision\Provider\ValueExpressionFunctionProvider;
use EonX\EasyDecision\Tests\Stub\Rule\RuleStub;
use EonX\EasyDecision\Tests\Stub\Rule\StopPropagationRuleStub;
use EonX\EasyDecision\Tests\Stub\Rule\WithExtraOutputRuleStub;
use EonX\EasyDecision\Tests\Stub\Rule\WithNonBlockingErrorExceptionRuleStub;
use EonX\EasyDecision\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyTest\Common\Trait\ExceptionTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;

final class DecisionTest extends AbstractUnitTestCase
{
    use ExceptionTrait;

    /**
     * @see testDecisions
     */
    public static function provideDecisionsData(): iterable
    {
        yield 'No rules' => [
            new ValueDecision(),
            [],
            [
                'value' => 5,
            ],
            5,
            [],
        ];

        yield 'Simple rule' => [
            new ValueDecision(),
            [self::createLanguageRule('add(5)')],
            [
                'value' => 5,
            ],
            10,
            [
                'add(5)' => 10,
            ],
        ];

        yield 'Rules with name and extra' => [
            new ValueDecision(),
            [
                self::createLanguageRule('add(5)'),
                self::createLanguageRule('add(10)', null, 'Add 10'),
                self::createLanguageRule('add(20)', null, null, [
                    'key' => 'value',
                ]),
                self::createLanguageRule('add(30)', null, 'Add 30', [
                    'key1' => 'value1',
                ]),
            ],
            [
                'value' => 5,
            ],
            70,
            [
                'add(5)' => 10,
                'Add 10' => 20,
                'add(20)' => [
                    'output' => 40,
                    'key' => 'value',
                ],
                'Add 30' => [
                    'output' => 70,
                    'key1' => 'value1',
                ],
            ],
        ];

        yield 'Consensus with name and extra' => [
            new ConsensusDecision(),
            [
                new WithExtraOutputRuleStub('Unsupported with extra', false, [
                    'key' => 'value',
                ], false),
                new RuleStub('Only false', false),
                new RuleStub('Only true', true),
                new WithExtraOutputRuleStub('True with extra', true, [
                    'key' => 'value',
                ]),
            ],
            [],
            true,
            [
                'Unsupported with extra' => [
                    'output' => 'unsupported',
                    'key' => 'value',
                ],
                'Only false' => false,
                'Only true' => true,
                'True with extra' => [
                    'output' => true,
                    'key' => 'value',
                ],
            ],
        ];

        yield 'Rules with priority' => [
            new ValueDecision(),
            [self::createLanguageRule('multiply(2)', 10), self::createLanguageRule('add(5)')],
            [
                'value' => 5,
            ],
            20,
            [
                'add(5)' => 10,
                'multiply(2)' => 20,
            ],
        ];

        yield 'Rule after non-blocking error' => [
            new ValueDecision(),
            [new WithNonBlockingErrorExceptionRuleStub(), self::createLanguageRule('add(5)')],
            [
                'value' => 5,
            ],
            10,
            [
                'non-blocking-error' => 'non-blocking-error',
                'add(5)' => 10,
            ],
        ];

        yield 'Rule with context' => [
            new ValueDecision(),
            [
                self::createLanguageRule('add(5)'),
                self::createLanguageRule('add(context.getOriginalInput()["value"])', null, 'Add original value'),
            ],
            [
                'value' => 7,
            ],
            19,
            [
                'add(5)' => 12,
                'Add original value' => 19,
            ],
        ];
    }

    /**
     * @param \EonX\EasyDecision\Rule\RuleInterface[] $rules
     */
    #[DataProvider('provideDecisionsData')]
    public function testDecisions(
        DecisionInterface $decision,
        array $rules,
        array $input,
        mixed $expectedOutput,
        array $expectedRulesOutput,
    ): void {
        $expressionLanguage = $this->createExpressionLanguage();
        $expressionLanguage->addFunctions(new ValueExpressionFunctionProvider()->getFunctions());

        $decision->setExpressionLanguage($expressionLanguage);

        $output = $decision
            ->addRules($rules)
            ->make($input);
        $context = $decision->getContext();

        self::assertEquals($expectedOutput, $output);
        self::assertEquals($decision::class, $context->getDecisionType());
        self::assertEquals($input, $context->getOriginalInput());
        self::assertEquals($expectedRulesOutput, $context->getRuleOutputs());
    }

    public function testMakeCreatesNewContextForEachCall(): void
    {
        $decision = new ValueDecision()
            ->addRule(self::createLanguageRule('value + 1'))
            ->setExpressionLanguage($this->createExpressionLanguage());

        $decision->make([
            'value' => 5,
        ]);
        $firstContext = $decision->getContext();
        $decision->make([
            'value' => 10,
        ]);
        $secondContext = $decision->getContext();

        self::assertSame([
            'value' => 5,
        ], $firstContext->getOriginalInput());
        self::assertSame([
            'value + 1' => 6,
        ], $firstContext->getRuleOutputs());
        self::assertSame([
            'value' => 10,
        ], $secondContext->getOriginalInput());
        self::assertSame([
            'value + 1' => 11,
        ], $secondContext->getRuleOutputs());
    }

    /**
     * @param class-string<\EonX\EasyDecision\Decision\DecisionInterface> $decisionClass
     */
    #[TestWith([AffirmativeDecision::class])]
    #[TestWith([ConsensusDecision::class])]
    #[TestWith([UnanimousDecision::class])]
    public function testMakeDoesNotKeepStateOfPreviousCall(string $decisionClass): void
    {
        $decision = new $decisionClass();
        $decision->addRule(self::createLanguageRule('value'))
            ->setExpressionLanguage($this->createExpressionLanguage());

        $outputs = \array_map(
            static fn(bool $value): mixed => $decision->make([
                'value' => $value,
            ]),
            [true, false, false, true]
        );

        self::assertSame([true, false, false, true], $outputs);
    }

    public function testMakeThrowsExceptionWithCodeAndPreviousExceptionOfRule(): void
    {
        $expressionLanguage = $this->createExpressionLanguage()
            ->addFunction(new ExpressionFunction(
                'fail',
                static fn(): never => throw new RuntimeException('Some message', 42)
            ));
        $decision = new ValueDecision('some-decision')
            ->addRule(self::createLanguageRule('fail()'))
            ->setExpressionLanguage($expressionLanguage);

        $this->safeCall(static fn(): mixed => $decision->make([
            'value' => 5,
        ]));

        $this->assertThrownException(
            UnableToMakeDecisionException::class,
            42,
            RuntimeException::class,
            \sprintf('Decision "some-decision" of type "%s": Some message', ValueDecision::class)
        );
    }

    #[TestWith([[false], [
        'add(5)' => 10,
        'some-stop-propagation' => 10,
        'add(10)' => 'skipped',
    ]], 'false')]
    #[TestWith([[null], [
        'add(5)' => 10,
        'some-stop-propagation' => 10,
    ]], 'null')]
    #[TestWith([[], [
        'add(5)' => 10,
        'some-stop-propagation' => 10,
    ]], 'no argument')]
    public function testSetExitOnPropagationStopped(array $arguments, array $expectedRulesOutput): void
    {
        $expressionLanguage = $this->createExpressionLanguage();
        $expressionLanguage->addFunctions(new ValueExpressionFunctionProvider()->getFunctions());
        $decision = new ValueDecision()
            ->addRules([
                self::createLanguageRule('add(5)'),
                new StopPropagationRuleStub('some-stop-propagation', 10, true),
                self::createLanguageRule('add(10)'),
            ])
            ->setExpressionLanguage($expressionLanguage);

        $decision->setExitOnPropagationStopped(...$arguments);
        $output = $decision->make([
            'value' => 5,
        ]);

        self::assertSame(10, $output);
        self::assertSame($expectedRulesOutput, $decision->getContext()->getRuleOutputs());
    }
}
