<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Fixture\App\StreamWrapper;

trait HttpsStreamWrapperTrait
{
    /**
     * @var string[]
     */
    private static array $requestedUrls = [];

    private static string $responseBody = '';

    private string $unreadBody = '';

    public function getStatistics(): array
    {
        return [];
    }

    public function isEndOfFile(): bool
    {
        return $this->unreadBody === '';
    }

    public function open(string $path): bool
    {
        self::$requestedUrls[] = $path;
        $this->unreadBody = self::$responseBody;

        return true;
    }

    public function read(): string
    {
        $body = $this->unreadBody;
        $this->unreadBody = '';

        return $body;
    }
}
