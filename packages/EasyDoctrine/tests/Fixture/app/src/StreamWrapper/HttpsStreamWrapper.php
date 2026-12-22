<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Fixture\App\StreamWrapper;

use AllowDynamicProperties;

#[AllowDynamicProperties]
final class HttpsStreamWrapper
{
    use HttpsStreamWrapperTrait {
        getStatistics as public stream_stat;
        isEndOfFile as public stream_eof;
        open as public stream_open;
        read as public stream_read;
    }

    /**
     * @return string[]
     */
    public static function getRequestedUrls(): array
    {
        return self::$requestedUrls;
    }

    public static function register(string $responseBody): void
    {
        self::$requestedUrls = [];
        self::$responseBody = $responseBody;

        \stream_wrapper_unregister('https');
        \stream_wrapper_register('https', self::class);
    }

    public static function restore(): void
    {
        \stream_wrapper_restore('https');
    }
}
