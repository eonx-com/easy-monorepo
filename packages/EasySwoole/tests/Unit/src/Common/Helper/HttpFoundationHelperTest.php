<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Helper;

use EonX\EasySwoole\Common\Helper\HttpFoundationHelper;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Swoole\Http\Request;

#[RequiresPhpExtension('openswoole')]
final class HttpFoundationHelperTest extends AbstractUnitTestCase
{
    public function testFromSwooleRequestSetsHeadersWithoutDeprecation(): void
    {
        $request = Request::create([]);
        self::assertInstanceOf(Request::class, $request);
        $request->parse(
            "POST /path?foo=bar HTTP/1.1\r\n"
            . "Host: example.com\r\n"
            . "Content-Type: application/json\r\n"
            . "Cookie: session=abc\r\n"
            . 'Authorization: Basic ' . \base64_encode('user:pass') . "\r\n"
            . "Content-Length: 2\r\n"
            . "\r\n"
            . '{}'
        );
        $deprecations = [];
        \set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;

            return true;
        }, \E_DEPRECATED | \E_USER_DEPRECATED);

        try {
            $result = HttpFoundationHelper::fromSwooleRequest($request);
        } finally {
            \restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame(
            [
                'authorization' => ['Basic ' . \base64_encode('user:pass')],
                'content-length' => ['2'],
                'content-type' => ['application/json'],
                'host' => ['example.com'],
                'php-auth-pw' => ['pass'],
                'php-auth-user' => ['user'],
            ],
            self::sortByKey($result->headers->all())
        );
        self::assertSame([], $result->attributes->all());
        self::assertSame('{}', $result->getContent());
        self::assertSame('bar', $result->query->get('foo'));
        self::assertSame('abc', $result->cookies->get('session'));
    }

    public function testFromSwooleRequestSkipsEmptyFiles(): void
    {
        $request = Request::create([]);
        self::assertInstanceOf(Request::class, $request);
        $filename = \tempnam(\sys_get_temp_dir(), 'easy-swoole');
        $request->files = [
            'empty_file' => [
                'error' => \UPLOAD_ERR_NO_FILE,
                'name' => '',
                'size' => 0,
                'tmp_name' => '',
                'type' => '',
            ],
            'invalid_file' => 'some-value',
            'some_file' => [
                'error' => \UPLOAD_ERR_OK,
                'name' => 'some-file.txt',
                'size' => 0,
                'tmp_name' => $filename,
                'type' => 'text/plain',
            ],
        ];

        $result = HttpFoundationHelper::fromSwooleRequest($request);

        self::assertSame(['some_file'], $result->files->keys());
        /** @var \Symfony\Component\HttpFoundation\File\UploadedFile $file */
        $file = $result->files->get('some_file');
        self::assertSame('some-file.txt', $file->getClientOriginalName());
        \unlink((string) $filename);
    }

    /**
     * @param array<string, list<string|null>> $headers
     *
     * @return array<string, list<string|null>>
     */
    private static function sortByKey(array $headers): array
    {
        \ksort($headers);

        return $headers;
    }
}
