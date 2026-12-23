<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Enum;

enum SomePermission: string
{
    case DocumentRead = 'document:read';
}
