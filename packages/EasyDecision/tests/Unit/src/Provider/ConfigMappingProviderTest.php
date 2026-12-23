<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Unit\Provider;

use EonX\EasyDecision\Decision\ConsensusDecision;
use EonX\EasyDecision\Decision\ValueDecision;
use EonX\EasyDecision\Exception\InvalidMappingException;
use EonX\EasyDecision\Provider\ConfigMappingProvider;
use EonX\EasyDecision\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ConfigMappingProviderTest extends AbstractUnitTestCase
{
    /**
     * @see testGetDecisionTypeThrowsException
     */
    public static function provideInvalidMappings(): iterable
    {
        yield 'Name is not configured' => [
            'decisionsConfig' => [
                'some-other-decision' => ValueDecision::class,
            ],
            'expectedMessage' => 'Decision for name "some-decision" is not configured',
        ];

        yield 'Class is empty' => [
            'decisionsConfig' => [
                'some-decision' => '',
            ],
            'expectedMessage' => 'Decision for name "some-decision" is not configured',
        ];

        yield 'Class does not exist' => [
            'decisionsConfig' => [
                'some-decision' => 'SomeMissingDecision',
            ],
            'expectedMessage' => 'Decision class "SomeMissingDecision" for name "some-decision"'
                . ' is not a valid classname',
        ];
    }

    public function testGetDecisionTypeSucceeds(): void
    {
        $mappingProvider = new ConfigMappingProvider([
            'some-decision' => ValueDecision::class,
            'some-other-decision' => ConsensusDecision::class,
        ]);

        self::assertSame(ValueDecision::class, $mappingProvider->getDecisionType('some-decision'));
        self::assertSame(ConsensusDecision::class, $mappingProvider->getDecisionType('some-other-decision'));
    }

    /**
     * @param string[] $decisionsConfig
     */
    #[DataProvider('provideInvalidMappings')]
    public function testGetDecisionTypeThrowsException(array $decisionsConfig, string $expectedMessage): void
    {
        $mappingProvider = new ConfigMappingProvider($decisionsConfig);

        $this->expectException(InvalidMappingException::class);
        $this->expectExceptionMessage($expectedMessage);

        $mappingProvider->getDecisionType('some-decision');
    }
}
