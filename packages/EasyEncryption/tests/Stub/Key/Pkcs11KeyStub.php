<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Stub\Key;

use EonX\EasyEncryption\Tests\Stub\Session\Pkcs11SessionStub;
use EonX\EasyEncryption\Tests\Stub\ValueObject\Pkcs11GcmParamsStub;
use EonX\EasyEncryption\Tests\Stub\ValueObject\Pkcs11MechanismStub;
use Pkcs11\Exception;

use const Pkcs11\CKM_AES_GCM;
use const Pkcs11\CKM_SHA512_HMAC;
use const Pkcs11\CKM_VENDOR_DEFINED;

final readonly class Pkcs11KeyStub
{
    private const string CIPHER = 'aes-256-gcm';

    private const int IV_LENGTH = 12;

    public function __construct(
        private Pkcs11SessionStub $session,
        private string $value,
    ) {}

    public function decrypt(Pkcs11MechanismStub $mechanism, string $ciphertext): string
    {
        $this->session->startOperation();
        $params = $this->getGcmParams($mechanism);
        $tagLength = \intdiv($params->tagLength, 8);

        $plaintext = \openssl_decrypt(
            \substr($ciphertext, self::IV_LENGTH, -$tagLength),
            self::CIPHER,
            $this->value,
            \OPENSSL_RAW_DATA,
            \substr($ciphertext, 0, self::IV_LENGTH),
            \substr($ciphertext, -$tagLength),
            $params->aad
        );

        return $plaintext === false ? throw new Exception('CKR_ENCRYPTED_DATA_INVALID') : $plaintext;
    }

    public function encrypt(Pkcs11MechanismStub $mechanism, string $plaintext): string
    {
        $this->session->startOperation();
        $params = $this->getGcmParams($mechanism);
        $iv = \random_bytes(self::IV_LENGTH);
        $tag = '';

        $ciphertext = \openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $this->value,
            \OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $params->aad,
            \intdiv($params->tagLength, 8)
        );

        return $iv . $ciphertext . $tag;
    }

    public function sign(Pkcs11MechanismStub $mechanism, string $data): string
    {
        $this->session->startOperation();

        if ($mechanism->id !== CKM_SHA512_HMAC) {
            throw new Exception('CKR_MECHANISM_INVALID');
        }

        return \hash_hmac('sha512', $data, $this->value, true);
    }

    private function getGcmParams(Pkcs11MechanismStub $mechanism): Pkcs11GcmParamsStub
    {
        if ($mechanism->id !== (CKM_VENDOR_DEFINED | CKM_AES_GCM) || $mechanism->params?->iv !== '') {
            throw new Exception('CKR_MECHANISM_INVALID');
        }

        return $mechanism->params;
    }
}
