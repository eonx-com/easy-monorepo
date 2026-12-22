<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\Common\Driver;

use EonX\EasyApiToken\Common\Driver\HashedApiKeyDriver;
use EonX\EasyApiToken\Common\ValueObject\HashedApiKey;
use EonX\EasyApiToken\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class HashedApiKeyDriverTest extends AbstractUnitTestCase
{
    /**
     * @see testDriver
     */
    public static function provideDriverData(): iterable
    {
        yield 'Int id' => [1, 'secret'];

        yield 'String id' => ['id', 'secret'];

        yield 'Custom version' => ['id', 'secret', 'my-version'];
    }

    /**
     * @see testDecodeReturnsNullWithInvalidKey
     */
    public static function provideInvalidKeys(): iterable
    {
        yield 'Not base64' => ['some-key!'];

        yield 'Not JSON' => [\base64_encode('some-key')];

        yield 'Without id' => [\base64_encode('{"secret":"some-secret"}')];

        yield 'Without secret' => [\base64_encode('{"id":"some-id"}')];
    }

    #[DataProvider('provideInvalidKeys')]
    public function testDecodeReturnsNullWithInvalidKey(string $hashedApiKey): void
    {
        self::assertNull(new HashedApiKeyDriver()->decode($hashedApiKey));
    }

    public function testDecodeUsesDefaultVersion(): void
    {
        $result = new HashedApiKeyDriver()
            ->decode(\base64_encode('{"id":"some-id","secret":"some-secret"}'));

        self::assertSame('v1', $result?->getVersion());
    }

    #[DataProvider('provideDriverData')]
    public function testDriver(int|string $id, string $secret, ?string $version = null): void
    {
        $driver = new HashedApiKeyDriver();
        $token = $driver->encode($id, $secret, $version);
        $hashedApiKey = $driver->decode($token);

        $expectedPayload = [
            'id' => $id,
            'secret' => $secret,
            'version' => $version ?? HashedApiKey::DEFAULT_VERSION,
        ];

        self::assertInstanceOf(HashedApiKey::class, $hashedApiKey);
        self::assertEquals($expectedPayload['id'], $hashedApiKey->getId());
        self::assertEquals($expectedPayload['secret'], $hashedApiKey->getSecret());
        self::assertEquals($expectedPayload['version'], $hashedApiKey->getVersion());
        self::assertEquals($token, $hashedApiKey->getOriginalToken());
        self::assertEquals($expectedPayload, $hashedApiKey->getPayload());
    }
}
