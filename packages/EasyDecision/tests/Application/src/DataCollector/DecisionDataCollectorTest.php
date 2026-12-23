<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Application\DataCollector;

use EonX\EasyDecision\Configurator\AddRulesDecisionConfigurator;
use EonX\EasyDecision\Configurator\SetExpressionLanguageDecisionConfigurator;
use EonX\EasyDecision\DataCollector\DecisionDataCollector;
use EonX\EasyDecision\Decision\ConsensusDecision;
use EonX\EasyDecision\Decision\ValueDecision;
use EonX\EasyDecision\Factory\DecisionFactoryInterface;
use EonX\EasyDecision\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyDecision\Tests\Fixture\App\Configurator\SomeDecisionConfigurator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class DecisionDataCollectorTest extends AbstractApplicationTestCase
{
    public function testCollectSucceeds(): void
    {
        $packageDir = \dirname(__DIR__, 4);
        $configurators = [
            [
                'class' => SetExpressionLanguageDecisionConfigurator::class,
                'filename' => $packageDir . '/src/Configurator/SetExpressionLanguageDecisionConfigurator.php',
                'priority' => -5000,
            ],
            [
                'class' => SomeDecisionConfigurator::class,
                'filename' => $packageDir . '/tests/Fixture/app/src/Configurator/SomeDecisionConfigurator.php',
                'priority' => -100,
            ],
            [
                'class' => AddRulesDecisionConfigurator::class,
                'filename' => $packageDir . '/src/Configurator/AddRulesDecisionConfigurator.php',
                'priority' => 0,
            ],
        ];
        $decisionFactory = self::getService(DecisionFactoryInterface::class);
        $decisionFactory->createValueDecision('some-made-decision')
            ->make([
                'value' => 5,
            ]);
        $decisionFactory->createConsensusDecision('some-not-made-decision');

        $collector = self::collectAndReload();

        self::assertSame([
            [
                'configurators' => $configurators,
                'context' => [
                    'decision_type' => ValueDecision::class,
                    'original_input' => [
                        'value' => 5,
                    ],
                    'rule_output' => [
                        'add(10)' => 15,
                    ],
                ],
                'name' => 'some-made-decision',
            ],
            [
                'configurators' => $configurators,
                'context' => [
                    'decision_type' => ConsensusDecision::class,
                    'original_input' => 'Decision not made...',
                    'rule_output' => [],
                ],
                'name' => 'some-not-made-decision',
            ],
        ], $collector->getDecisions());
    }

    private static function collectAndReload(): DecisionDataCollector
    {
        /** @var \Symfony\Component\HttpKernel\Profiler\Profiler $profiler */
        $profiler = self::getService('profiler');
        /** @var \Symfony\Component\HttpKernel\Profiler\Profile $profile */
        $profile = $profiler->collect(new Request(), new Response());
        $profiler->saveProfile($profile);
        /** @var \Symfony\Component\HttpKernel\Profiler\Profile $reloadedProfile */
        $reloadedProfile = $profiler->loadProfile($profile->getToken());
        /** @var \EonX\EasyDecision\DataCollector\DecisionDataCollector $collector */
        $collector = $reloadedProfile->getCollector(DecisionDataCollector::class);

        return $collector;
    }
}
