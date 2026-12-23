<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\PhpUnit;

use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Trait\HttpClientUnitTestTrait;
use PHPUnit\Framework\TestCase;

abstract class AbstractHttpClientTraitTestCase extends TestCase
{
    use HttpClientUnitTestTrait;

    public function testFirstDoesNotUseTheResponse(): void
    {
        self::arrangeHttpResponse('GET', 'https://example.com/some-path');

        self::assertFalse(TestResponseFactory::areAllResponsesUsed());
    }

    public function testSecondHasNoResponses(): void
    {
        self::assertTrue(TestResponseFactory::areAllResponsesUsed());
    }
}
