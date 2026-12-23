<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Application\Middleware;

use EonX\EasyDecision\Configurator\AddRulesDecisionConfigurator;
use EonX\EasyDecision\Configurator\DecisionConfiguratorInterface;
use EonX\EasyDecision\Configurator\SetExpressionLanguageDecisionConfigurator;
use EonX\EasyDecision\Factory\DecisionFactoryInterface;
use EonX\EasyDecision\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyDecision\Tests\Fixture\App\Configurator\SomeDecisionConfigurator;
use EonX\EasyDecision\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyDecision\Tests\Fixture\App\MessageHandler\SomeMessageHandler;
use EonX\EasyTest\Common\Trait\MessengerAssertionsTrait;
use Symfony\Component\Messenger\MessageBusInterface;

final class ResetDecisionMiddlewareTest extends AbstractApplicationTestCase
{
    use MessengerAssertionsTrait;

    public function testHandleKeepsDecisionsWhenMessageIsDispatched(): void
    {
        $decisionFactory = self::getService(DecisionFactoryInterface::class);
        $decision = $decisionFactory->createValueDecision('some-decision');

        self::getService(MessageBusInterface::class)->dispatch(new SomeMessage('some-handler-decision'));

        self::assertSame([$decision], $decisionFactory->getConfiguredDecisions());
        self::assertSame(
            [
                SetExpressionLanguageDecisionConfigurator::class,
                SomeDecisionConfigurator::class,
                AddRulesDecisionConfigurator::class,
            ],
            \array_map(
                static fn(DecisionConfiguratorInterface $configurator): string => $configurator::class,
                $decisionFactory->getConfiguratorsByDecision($decision)
            )
        );
    }

    public function testHandleResetsDecisionsBeforeEachConsumedMessage(): void
    {
        $decisionFactory = self::getService(DecisionFactoryInterface::class);
        $decision = $decisionFactory->createValueDecision('some-decision');
        $messageBus = self::getService(MessageBusInterface::class);
        $messageBus->dispatch(new SomeMessage('some-first-decision'));
        $messageBus->dispatch(new SomeMessage('some-second-decision'));

        self::consumeAsyncMessages();

        self::assertSame([[], []], self::getService(SomeMessageHandler::class)->getReceivedDecisionNames());
        self::assertSame([], $decisionFactory->getConfiguratorsByDecision($decision));
    }
}
