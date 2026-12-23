<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\Autoloader;

final class ClassHidingAutoloader
{
    public static function hide(string $hiddenClass): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader, $hiddenClass): void {
                if ($class !== $hiddenClass) {
                    $autoloader($class);
                }
            });
        }
    }
}
