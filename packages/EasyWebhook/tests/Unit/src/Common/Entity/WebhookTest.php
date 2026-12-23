<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Common\Entity;

use DateTime;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;

final class WebhookTest extends AbstractUnitTestCase
{
    public function testGetHttpClientOptionsMergesHeadersAndQueries(): void
    {
        $webhook = Webhook::create('https://eonx.com')
            ->header('X-Other-Header', 'other-value')
            ->httpClientOptions([
                'headers' => [
                    'X-Some-Header' => 'some-value',
                ],
                'query' => [
                    'some-query' => 'some-value',
                ],
            ])
            ->query('other-query', 'other-value');

        $result = $webhook->getHttpClientOptions();

        self::assertSame([
            'headers' => [
                'X-Some-Header' => 'some-value',
                'X-Other-Header' => 'other-value',
            ],
            'query' => [
                'some-query' => 'some-value',
                'other-query' => 'other-value',
            ],
        ], $result);
    }

    public function testSettersGetters(): void
    {
        $body = [
            'key' => 'value',
        ];
        $event = 'my-event';
        $extra = [
            'key' => 'value',
        ];
        $httpOptions = [
            'key' => 'value',
            'query' => [
                'query' => 'value',
            ],
            'headers' => [
                'header' => 'value',
            ],
        ];
        $maxAttempt = 5;
        $secret = 'my-secret';
        $sendAfter = new DateTime();
        $url = 'https://eonx.com';

        $webhook = Webhook::create($url, $body);
        $webhook
            ->allowRerun()
            ->body($body)
            ->event($event)
            ->extra($extra)
            ->header('header', 'value')
            ->headers([
                'header' => 'value',
            ])
            ->httpClientOptions($httpOptions)
            ->maxAttempt($maxAttempt)
            ->mergeExtra([
                'key1' => 'value1',
            ])
            ->query('query', 'value')
            ->queries([
                'query' => 'value',
            ])
            ->secret($secret)
            ->sendAfter($sendAfter)
            ->sendNow()
            ->url($url);
        $webhook->toArray();

        self::assertEquals($body, $webhook->getBody());
        self::assertEquals($event, $webhook->getEvent());
        self::assertEquals($extra + [
            'key1' => 'value1',
        ], $webhook->getExtra());
        self::assertEquals($httpOptions, $webhook->getHttpClientOptions());
        self::assertEquals($maxAttempt, $webhook->getMaxAttempt());
        self::assertEquals($secret, $webhook->getSecret());
        self::assertEquals($sendAfter, $webhook->getSendAfter());
        self::assertTrue($webhook->isSendNow());
        self::assertEquals($url, $webhook->getUrl());
    }
}
