<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Fixture\Autoloader;

final class SqlitePlatformAutoloader
{
    public static function unregister(): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader): void {
                if (\str_ends_with(\strtolower($class), '\sqliteplatform') === false) {
                    $autoloader($class);
                }
            });
        }
    }
}
