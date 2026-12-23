<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Fixture\App\Configurator;

use EonX\EasyDecision\Configurator\AbstractDecisionConfigurator;
use EonX\EasyDecision\Decision\DecisionInterface;
use EonX\EasyDecision\Provider\ValueExpressionFunctionProvider;

final class SomeDecisionConfigurator extends AbstractDecisionConfigurator
{
    public function __construct(
        private readonly ValueExpressionFunctionProvider $functionProvider,
    ) {
        parent::__construct(-100);
    }

    public function configure(DecisionInterface $decision): void
    {
        $decision->getExpressionLanguage()
            ?->addFunctions($this->functionProvider->getFunctions());
    }
}
