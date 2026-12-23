<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Fixture\App\Recorder;

use GuzzleHttp\Client;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

final class ReportRecorder
{
    /**
     * @var list<array>
     */
    private array $reports = [];

    public function __invoke(RequestInterface $request): PromiseInterface
    {
        /** @var array{events: list<array>} $payload */
        $payload = \json_decode((string) $request->getBody(), true, flags: \JSON_THROW_ON_ERROR);

        foreach ($payload['events'] as $event) {
            $this->reports[] = $event;
        }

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
        return $this->reports;
    }
}
