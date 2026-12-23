<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Stub\Session;

use EonX\EasyEncryption\Tests\Stub\Key\Pkcs11KeyStub;
use Pkcs11\Exception;
use Throwable;

use const Pkcs11\CKA_LABEL;
use const Pkcs11\CKU_USER;

final class Pkcs11SessionStub
{
    /**
     * @var \Throwable[]
     */
    private array $failures = [];

    private bool $isLoggedIn = false;

    private bool $isLost = false;

    private int $searchesCount = 0;

    /**
     * @param array<string, string> $keys
     */
    public function __construct(
        private readonly array $keys,
        private readonly string $userPin,
    ) {}

    public function failNextOperation(Throwable $throwable): void
    {
        $this->failures[] = $throwable;
    }

    /**
     * @param array<int, string> $template
     *
     * @return \EonX\EasyEncryption\Tests\Stub\Key\Pkcs11KeyStub[]
     */
    public function findObjects(array $template): array
    {
        if ($this->isLoggedIn === false) {
            throw new Exception('CKR_USER_NOT_LOGGED_IN');
        }

        $this->searchesCount++;
        $value = $this->keys[$template[CKA_LABEL]] ?? null;

        return $value === null ? [] : [new Pkcs11KeyStub($this, $value)];
    }

    public function getSearchesCount(): int
    {
        return $this->searchesCount;
    }

    public function login(int $userType, string $pin): void
    {
        if ($userType !== CKU_USER || $pin !== $this->userPin) {
            throw new Exception('CKR_PIN_INCORRECT');
        }

        $this->isLoggedIn = true;
    }

    public function lose(): void
    {
        $this->isLost = true;
    }

    public function startOperation(): void
    {
        if ($this->isLost) {
            throw new Exception('(0x00000006/CKR_FUNCTION_FAILED) PKCS#11 module error');
        }

        $failure = \array_shift($this->failures);

        if ($failure !== null) {
            throw $failure;
        }
    }
}
