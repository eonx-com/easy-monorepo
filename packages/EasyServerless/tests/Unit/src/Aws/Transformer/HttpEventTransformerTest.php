<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Aws\Transformer;

use EonX\EasyServerless\Aws\Transformer\HttpEventTransformer;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class HttpEventTransformerTest extends AbstractUnitTestCase
{
    /**
     * @see testTransformSucceeds
     */
    public static function provideEvents(): iterable
    {
        yield 'no headers' => [['path' => '/'], ['path' => '/']];

        yield 'one cookie header' => [
            ['multiValueHeaders' => ['cookie' => ['not-a-cookie']]],
            ['multiValueHeaders' => ['cookie' => ['not-a-cookie']]],
        ];

        yield 'several cookie headers' => [
            ['multiValueHeaders' => ['accept' => ['*/*'], 'cookie' => ['first=1', 'not-a-cookie', 'second=2']]],
            ['multiValueHeaders' => ['accept' => ['*/*'], 'cookie' => ['first=1; second=2']]],
        ];
    }

    #[DataProvider('provideEvents')]
    public function testTransformSucceeds(array $event, array $expectedEvent): void
    {
        $result = new HttpEventTransformer()
            ->transform($event);

        self::assertSame($expectedEvent, $result);
    }
}
