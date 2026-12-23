<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Fixture\Autoloader;

final class NamespaceHidingAutoloader
{
    public static function hide(string $namespace): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader, $namespace): void {
                if (\str_starts_with($class, $namespace) === false) {
                    $autoloader($class);
                }
            });
        }
    }
}
