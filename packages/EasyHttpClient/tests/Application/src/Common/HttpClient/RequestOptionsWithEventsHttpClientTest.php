<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Application\Common\HttpClient;

use EonX\EasyHttpClient\Common\Enum\HttpOption;
use EonX\EasyHttpClient\Common\Event\HttpRequestSentEvent;
use EonX\EasyHttpClient\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyHttpClient\Tests\Fixture\App\Client\SomeClient;
use EonX\EasyHttpClient\Tests\Fixture\App\Modifier\AnotherHeaderModifier;
use EonX\EasyHttpClient\Tests\Fixture\App\Modifier\SomeHeaderModifier;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Response\SimpleTestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class RequestOptionsWithEventsHttpClientTest extends AbstractApplicationTestCase
{
    /**
     * @see testRequestDataModifiersChangeRequest
     */
    public static function provideRequestDataModifiersData(): iterable
    {
        yield 'all registered modifiers' => [
            'environment' => 'modifiers',
            'options' => [],
            'expectedHeaders' => ['X-Another: another-value', 'X-Some: some-value'],
        ];

        yield 'modifiers are disabled in the config' => [
            'environment' => 'modifiers_disabled',
            'options' => [],
            'expectedHeaders' => [],
        ];

        yield 'whitelist in the config' => [
            'environment' => 'modifiers_whitelist',
            'options' => [],
            'expectedHeaders' => ['X-Some: some-value'],
        ];

        yield 'whitelist in the request options' => [
            'environment' => 'modifiers',
            'options' => [HttpOption::RequestDataModifiersWhitelist->value => [AnotherHeaderModifier::class]],
            'expectedHeaders' => ['X-Another: another-value'],
        ];

        yield 'whitelists in the config and in the request options' => [
            'environment' => 'modifiers_whitelist',
            'options' => [HttpOption::RequestDataModifiersWhitelist->value => [AnotherHeaderModifier::class]],
            'expectedHeaders' => ['X-Another: another-value', 'X-Some: some-value'],
        ];

        yield 'modifiers in the request options' => [
            'environment' => 'test',
            'options' => [HttpOption::RequestDataModifiers->value => [new SomeHeaderModifier()]],
            'expectedHeaders' => ['X-Some: some-value'],
        ];
    }

    #[DataProvider('provideRequestDataModifiersData')]
    public function testRequestDataModifiersChangeRequest(
        string $environment,
        array $options,
        array $expectedHeaders,
    ): void {
        self::bootKernel(['environment' => $environment]);

        $event = self::makeRequest($options);

        self::assertSame($expectedHeaders, $event->getRequestData()->getOptions()['headers'] ?? []);
    }

    public function testRequestWithExtraDispatchesEventWithExtra(): void
    {
        $event = self::makeRequest([
            HttpOption::RequestDataExtra->value => [
                'some-key' => 'some-value',
            ],
        ]);

        self::assertSame(['some-key' => 'some-value'], $event->getExtra());
    }

    public function testRequestWithoutExtraDispatchesEventWithEmptyExtra(): void
    {
        $event = self::makeRequest([]);

        self::assertSame([], $event->getExtra());
    }

    private static function makeRequest(array $options): HttpRequestSentEvent
    {
        TestResponseFactory::addResponse(new SimpleTestResponse('https://eonx.com/'));

        self::getService(SomeClient::class)->makeRequest($options)
            ->getContent();

        /** @var \EonX\EasyTest\EasyEventDispatcher\Dispatcher\EventDispatcherStub $eventDispatcher */
        $eventDispatcher = self::getService(EventDispatcherInterface::class);
        self::assertCount(1, $eventDispatcher->getDispatchedEvents());
        $event = $eventDispatcher->getDispatchedEvents()[0]['event'];
        self::assertInstanceOf(HttpRequestSentEvent::class, $event);

        return $event;
    }
}
