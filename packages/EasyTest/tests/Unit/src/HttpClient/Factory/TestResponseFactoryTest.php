<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\HttpClient\Factory;

use Closure;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Response\SimpleTestResponse;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;

final class TestResponseFactoryTest extends TestCase
{
    protected function tearDown(): void
    {
        TestResponseFactory::reset();

        parent::tearDown();
    }

    /**
     * @see testItThrowsTheFirstExceptionAgain
     */
    public static function provideCallsAfterAnException(): iterable
    {
        yield 'areAllResponsesUsed' => [
            'call' => TestResponseFactory::areAllResponsesUsed(...),
        ];

        yield 'current' => [
            'call' => static function (): void {
                $factory = new TestResponseFactory();
                $factory->current();
            },
        ];

        yield 'throwException' => [
            'call' => static fn() => TestResponseFactory::throwException(new LogicException('another-message')),
        ];
    }

    public function testAreAllResponsesUsedReturnsFalseUntilTheLastResponseIsUsed(): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());
        TestResponseFactory::addResponse(new SimpleTestResponse('https://example.com/first'));
        TestResponseFactory::addResponse(new SimpleTestResponse('https://example.com/second'));

        $httpClient->request('GET', 'https://example.com/first');
        $resultAfterFirstRequest = TestResponseFactory::areAllResponsesUsed();
        $httpClient->request('GET', 'https://example.com/second');
        $resultAfterSecondRequest = TestResponseFactory::areAllResponsesUsed();

        self::assertFalse($resultAfterFirstRequest);
        self::assertTrue($resultAfterSecondRequest);
    }

    public function testItFailsWhenThereIsNoResponseForTheRequest(): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());

        try {
            $httpClient->request('POST', 'https://example.com/some-path');
        } catch (RuntimeException $exception) {
        }

        self::assertSame(
            'You should add a response to the TestResponseFactory for the request: '
            . 'POST https://example.com/some-path',
            isset($exception) ? $exception->getMessage() : null
        );
        self::assertSame($exception ?? null, TestResponseFactory::getException());
    }

    #[DataProvider('provideCallsAfterAnException')]
    public function testItThrowsTheFirstExceptionAgain(Closure $call): void
    {
        $firstException = new RuntimeException('some-message');

        try {
            TestResponseFactory::throwException($firstException);
        } catch (RuntimeException) {
        }

        try {
            $call();
        } catch (RuntimeException $exception) {
        }

        self::assertSame($firstException, $exception ?? null);
        self::assertSame($firstException, TestResponseFactory::getException());
    }

    public function testKeyIsNotSupported(): void
    {
        $sut = new TestResponseFactory();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Method is not supported');

        $sut->key();
    }

    public function testResetRemovesResponsesAndTheException(): void
    {
        TestResponseFactory::addResponse(new SimpleTestResponse('https://example.com'));

        try {
            TestResponseFactory::throwException(new RuntimeException('some-message'));
        } catch (RuntimeException) {
        }

        TestResponseFactory::reset();

        self::assertNull(TestResponseFactory::getException());
        self::assertTrue(TestResponseFactory::areAllResponsesUsed());
    }

    public function testRewindIsNotSupported(): void
    {
        $sut = new TestResponseFactory();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Method is not supported');

        $sut->rewind();
    }
}
