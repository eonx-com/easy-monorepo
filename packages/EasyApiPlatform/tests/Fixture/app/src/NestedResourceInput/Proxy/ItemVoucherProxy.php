<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\Proxy;

use Doctrine\Persistence\Proxy;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\ItemVoucher;

/**
 * @implements \Doctrine\Persistence\Proxy<\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\ItemVoucher>
 */
final class ItemVoucherProxy extends ItemVoucher implements Proxy
{
    public function __isInitialized(): bool
    {
        return true;
    }

    public function __load(): void {}
}
