<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Fixture\App\Enum;

use EonX\EasyUtils\Common\Enum\EnumTrait;

enum ThemeColor: string
{
    use EnumTrait;

    case Dark = 'dark';

    case Light = 'light';
}
