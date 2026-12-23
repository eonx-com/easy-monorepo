<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Fixture\App\MessageHandler;

use EonX\EasyDecision\Decision\DecisionInterface;
use EonX\EasyDecision\Factory\DecisionFactoryInterface;
use EonX\EasyDecision\Tests\Fixture\App\Message\SomeMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SomeMessageHandler
{
    /**
     * @var list<string[]>
     */
    private array $receivedDecisionNames = [];

    public function __construct(
        private readonly DecisionFactoryInterface $decisionFactory,
    ) {}

    public function __invoke(SomeMessage $message): void
    {
        $this->receivedDecisionNames[] = \array_map(
            static fn(DecisionInterface $decision): string => $decision->getName(),
            $this->decisionFactory->getConfiguredDecisions()
        );

        $this->decisionFactory->createValueDecision($message->getDecisionName());
    }

    /**
     * @return list<string[]>
     */
    public function getReceivedDecisionNames(): array
    {
        return $this->receivedDecisionNames;
    }
}
