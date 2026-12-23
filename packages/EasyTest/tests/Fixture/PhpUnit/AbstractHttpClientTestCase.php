<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\PhpUnit;

use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Throwable;

abstract class AbstractHttpClientTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        TestResponseFactory::reset();
    }

    public function testFailsAfterARequestWithoutAResponse(): void
    {
        $this->sendRequest();

        self::fail('failure-after-no-response');
    }

    public function testFailsWithoutRequests(): void
    {
        self::fail('failure-without-requests');
    }

    private function sendRequest(): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());

        try {
            $httpClient->request('GET', 'https://example.com/some-path');
        } catch (Throwable) {
        }
    }
}
