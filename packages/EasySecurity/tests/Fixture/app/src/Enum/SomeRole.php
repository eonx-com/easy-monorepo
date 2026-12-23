<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Enum;

enum SomeRole: string
{
    case Manager = 'some:manager';
}
