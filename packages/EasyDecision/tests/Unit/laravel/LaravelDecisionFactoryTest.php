<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Laravel;

use EonX\EasyDecision\Bundle\Enum\ConfigTag;
use EonX\EasyDecision\Configurator\SetExpressionLanguageDecisionConfigurator;
use EonX\EasyDecision\Decision\AffirmativeDecision;

final class LaravelDecisionFactoryTest extends AbstractLaravelTestCase
{
    public function testItUsesPackageConfigDefaults(): void
    {
        $app = $this->getApplication();

        $configKeys = \array_keys($app->make('config')->get('easy-decision'));
        \sort($configKeys);
        $configuratorClasses = \array_map(
            static fn(object $configurator): string => $configurator::class,
            \iterator_to_array($app->tagged(ConfigTag::DecisionConfigurator->value), false)
        );

        self::assertSame(['rules', 'type_mapping', 'use_expression_language'], $configKeys);
        self::assertContains(SetExpressionLanguageDecisionConfigurator::class, $configuratorClasses);
    }

    public function testSanity(): void
    {
        self::assertInstanceOf(
            AffirmativeDecision::class,
            $this->getDecisionFactory()
                ->createAffirmativeDecision('my-decision')
        );
    }
}
