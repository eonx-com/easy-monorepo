<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyApiPlatform\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class CollectDenormalizationErrorsCompilerPassTest extends AbstractUnitTestCase
{
    /**
     * @see testItCollectsDenormalizationErrorsOnlyWhenEasyErrorHandlerIsEnabled
     */
    public static function provideEnvironments(): iterable
    {
        yield 'EasyErrorHandler integration enabled' => [
            'environment' => 'test',
            'expectedDenormalizationContext' => [
                DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true,
            ],
        ];
        yield 'EasyErrorHandler integration disabled by shorthand' => [
            'environment' => 'disable_easy_error_handler',
            'expectedDenormalizationContext' => null,
        ];
        yield 'Denormalization context set by the application' => [
            'environment' => 'custom_denormalization_context',
            'expectedDenormalizationContext' => [
                AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
                DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true,
            ],
        ];
        yield 'Collecting denormalization errors disabled by the application' => [
            'environment' => 'disable_collect_denormalization_errors',
            'expectedDenormalizationContext' => [
                DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => false,
            ],
        ];
    }

    #[DataProvider('provideEnvironments')]
    public function testItCollectsDenormalizationErrorsOnlyWhenEasyErrorHandlerIsEnabled(
        string $environment,
        ?array $expectedDenormalizationContext,
    ): void {
        self::bootKernel(['environment' => $environment]);

        /** @var array{denormalization_context?: array<string, bool>} $defaults */
        $defaults = self::getContainer()->getParameter('api_platform.defaults');

        self::assertEquals($expectedDenormalizationContext, $defaults['denormalization_context'] ?? null);
    }
}
