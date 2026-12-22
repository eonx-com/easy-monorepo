<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Factory;

use Symfony\Component\HttpClient\Response\MockResponse;

final class SqsResponseFactory
{
    private bool $isFailing = false;

    /**
     * @var list<array{url: string, visibilityTimeouts: array<string, int>}>
     */
    private array $requests = [];

    public function __invoke(string $method, string $url, array $options): MockResponse
    {
        if ($this->isFailing) {
            return new MockResponse('{"__type":"SomeError","message":"Some SQS error"}', [
                'http_code' => 400,
            ]);
        }

        /** @var array{QueueUrl: string, Entries: list<array{Id: string, VisibilityTimeout: int}>} $payload */
        $payload = \json_decode((string) $options['body'], true, flags: \JSON_THROW_ON_ERROR);
        $this->requests[] = [
            'url' => $payload['QueueUrl'],
            'visibilityTimeouts' => \array_column($payload['Entries'], 'VisibilityTimeout', 'Id'),
        ];

        return new MockResponse('{"Successful":[],"Failed":[]}');
    }

    public function fail(): void
    {
        $this->isFailing = true;
    }

    /**
     * @return list<array{url: string, visibilityTimeouts: array<string, int>}>
     */
    public function getRequests(): array
    {
        return $this->requests;
    }
}
