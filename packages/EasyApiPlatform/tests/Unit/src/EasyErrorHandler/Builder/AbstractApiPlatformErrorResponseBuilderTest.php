<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Unit\EasyErrorHandler\Builder;

use EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\Builder\NestedKeyErrorResponseBuilder;
use EonX\EasyApiPlatform\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyErrorHandler\Common\Translator\TranslatorInterface;
use RuntimeException;

final class AbstractApiPlatformErrorResponseBuilderTest extends AbstractUnitTestCase
{
    public function testItResolvesNestedKeys(): void
    {
        $sut = new NestedKeyErrorResponseBuilder(
            self::getService(TranslatorInterface::class),
            null,
            [
                'extended_exception_keys' => [
                    'class' => 'custom_class',
                ],
            ]
        );

        $data = $sut->buildData(new RuntimeException('Some message'), []);

        self::assertSame(
            [
                'custom_class' => RuntimeException::class,
                'some_unknown_key' => 'some value',
            ],
            $data
        );
    }
}
