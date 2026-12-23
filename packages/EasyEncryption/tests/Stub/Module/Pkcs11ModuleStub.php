<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Stub\Module;

use EonX\EasyEncryption\Tests\Stub\Key\Pkcs11KeyStub;
use EonX\EasyEncryption\Tests\Stub\Session\Pkcs11SessionStub;
use EonX\EasyEncryption\Tests\Stub\ValueObject\Pkcs11GcmParamsStub;
use EonX\EasyEncryption\Tests\Stub\ValueObject\Pkcs11MechanismStub;
use Pkcs11\Exception;
use RuntimeException;

use const Pkcs11\CKF_RW_SESSION;
use const Pkcs11\CKM_AES_GCM;
use const Pkcs11\CKM_VENDOR_DEFINED;

final class Pkcs11ModuleStub
{
    public const string LIBRARY_PATH = '/opt/cloudhsm/lib/libcloudhsm_pkcs11.so';

    private const int SLOT = 7;

    private static bool $isAvailable = true;

    /**
     * @var array<string, string>
     */
    private static array $keys = [];

    /**
     * @var \EonX\EasyEncryption\Tests\Stub\Session\Pkcs11SessionStub[]
     */
    private static array $sessions = [];

    /**
     * @var int[]
     */
    private static array $slots = [self::SLOT];

    private static string $userPin = 'some-user:some-pin';

    public function __construct(string $modulePath)
    {
        if ($modulePath !== self::LIBRARY_PATH || self::$isAvailable === false) {
            throw new Exception(\sprintf('Unable to initialise PKCS11 module: %s', $modulePath));
        }
    }

    public static function decrypt(string $keyName, string $aad, string $encrypted): string
    {
        $mechanism = new Pkcs11MechanismStub(CKM_VENDOR_DEFINED | CKM_AES_GCM, new Pkcs11GcmParamsStub('', $aad, 128));

        return new Pkcs11KeyStub(self::getLastSession(), self::$keys[$keyName])
            ->decrypt($mechanism, (string) \hex2bin($encrypted));
    }

    public static function getLastSession(): Pkcs11SessionStub
    {
        return self::$sessions[\count(self::$sessions) - 1]
            ?? throw new RuntimeException('No session is opened.');
    }

    public static function getOpenedSessionsCount(): int
    {
        return \count(self::$sessions);
    }

    public static function makeUnavailable(): void
    {
        self::$isAvailable = false;
    }

    public static function removeSlots(): void
    {
        self::$slots = [];
    }

    /**
     * @param array<string, string> $keys
     */
    public static function setKeys(array $keys): void
    {
        self::$keys = $keys;
    }

    public static function setUserPin(string $userPin): void
    {
        self::$userPin = $userPin;
    }

    /**
     * @return int[]
     */
    public function getSlotList(): array
    {
        return self::$slots;
    }

    public function openSession(int $slot, int $flags): Pkcs11SessionStub
    {
        if (\in_array($slot, self::$slots, true) === false || $flags !== CKF_RW_SESSION) {
            throw new Exception('CKR_ARGUMENTS_BAD');
        }

        return self::$sessions[] = new Pkcs11SessionStub(self::$keys, self::$userPin);
    }
}
