<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Fixture\App\Recorder;

use GuzzleHttp\Client;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

final class RequestRecorder
{
    private const string NOTIFY_HOST = 'notify.bugsnag.com';

    private const string SESSIONS_HOST = 'sessions.bugsnag.com';

    /**
     * @var array<string, list<array>>
     */
    private array $payloads = [];

    public function __invoke(RequestInterface $request): PromiseInterface
    {
        /** @var array $payload */
        $payload = \json_decode((string) $request->getBody(), true, flags: \JSON_THROW_ON_ERROR);
        $this->payloads[$request->getUri()->getHost()][] = $payload;

        return new FulfilledPromise(new Response());
    }

    public function createHttpClient(): Client
    {
        return new Client(['handler' => $this]);
    }

    /**
     * @return list<array>
     */
    public function getReports(): array
    {
        $reports = [];

        foreach ($this->payloads[self::NOTIFY_HOST] ?? [] as $payload) {
            foreach ($payload['events'] as $event) {
                $reports[] = $event;
            }
        }

        return $reports;
    }

    /**
     * @return list<int> Number of started sessions in each request
     */
    public function getSentSessionCounts(): array
    {
        return \array_map(
            static fn(array $payload): int => (int) \array_sum(
                \array_column($payload['sessionCounts'], 'sessionsStarted')
            ),
            $this->payloads[self::SESSIONS_HOST] ?? []
        );
    }
}
