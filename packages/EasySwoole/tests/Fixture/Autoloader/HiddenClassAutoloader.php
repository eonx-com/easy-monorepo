<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Fixture\Autoloader;

final class HiddenClassAutoloader
{
    public static function register(string ...$hiddenClasses): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader, $hiddenClasses): void {
                if (\in_array($class, $hiddenClasses, true) === false) {
                    $autoloader($class);
                }
            });
        }
    }
}
