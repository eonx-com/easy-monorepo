<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Fixture\Autoloader;

use Composer\InstalledVersions;

final class PhpseclibAutoloader
{
    private const string NAMESPACE_PATTERN = '/phpseclib[34]\b/';

    public static function registerWithNamespace(string $namespace): void
    {
        self::unregister();

        $directory = InstalledVersions::getInstallPath('phpseclib/phpseclib') . '/phpseclib/';

        \spl_autoload_register(static function (string $class) use ($namespace, $directory): void {
            $file = $directory . \strtr(\substr($class, \strlen($namespace) + 1), '\\', '/') . '.php';

            if (\str_starts_with($class, $namespace . '\\') && \is_file($file)) {
                $code = (string) \preg_replace(
                    self::NAMESPACE_PATTERN,
                    $namespace,
                    (string) \file_get_contents($file)
                );

                eval(\str_replace(['<?php', '__DIR__'], ['', \var_export(\dirname($file), true)], $code));
            }
        });
    }

    public static function unregister(): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader): void {
                if (\preg_match(self::NAMESPACE_PATTERN, $class) !== 1) {
                    $autoloader($class);
                }
            });
        }
    }
}
