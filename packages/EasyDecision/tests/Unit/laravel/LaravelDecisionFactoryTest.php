<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Laravel;

use EonX\EasyDecision\Decision\AffirmativeDecision;

final class LaravelDecisionFactoryTest extends AbstractLaravelTestCase
{
    public function testItUsesPackageConfigDefaults(): void
    {
        $configKeys = \array_keys($this->getApplication()->make('config')->get('easy-decision'));
        $decision = $this->getDecisionFactory()
            ->createAffirmativeDecision('my-decision');

        self::assertSame(['rules', 'type_mapping', 'use_expression_language'], $configKeys);
        self::assertNotNull($decision->getExpressionLanguage());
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
