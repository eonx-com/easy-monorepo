<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Stub\Helper;

use EonX\EasyUtils\Common\Helper\StoppableInterface;
use EonX\EasyUtils\Common\Helper\StoppableTrait;

final class StoppableHelperStub implements StoppableInterface
{
    use StoppableTrait;
}
