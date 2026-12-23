<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Common\Translator;

use EonX\EasyErrorHandler\Common\Translator\TranslatorInterface;
use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class TranslatorTest extends AbstractApplicationTestCase
{
    /**
     * @see testTransUsesPackageTranslation
     */
    public static function provideTransData(): iterable
    {
        yield 'Default locale' => [
            'message' => 'exceptions.not_found',
            'parameters' => [],
            'locale' => null,
            'expectedTranslation' => 'Not Found',
        ];

        yield 'Requested locale' => [
            'message' => 'exceptions.not_found',
            'parameters' => [],
            'locale' => 'fr',
            'expectedTranslation' => 'Introuvable',
        ];

        yield 'Parameters' => [
            'message' => 'violations.invalid_iri_value',
            'parameters' => ['%iri%' => 'some-iri'],
            'locale' => null,
            'expectedTranslation' => 'Invalid IRI "some-iri".',
        ];
    }

    #[DataProvider('provideTransData')]
    public function testTransUsesPackageTranslation(
        string $message,
        array $parameters,
        ?string $locale,
        string $expectedTranslation,
    ): void {
        self::bootKernel();
        $sut = self::getService(TranslatorInterface::class);

        $result = $sut->trans($message, $parameters, $locale);

        self::assertSame($expectedTranslation, $result);
    }
}
