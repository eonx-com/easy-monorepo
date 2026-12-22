<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Unit\Bundle;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasySchedule\Bundle\EasyScheduleBundle;
use EonX\EasySchedule\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

final class EasyScheduleBundleTest extends AbstractUnitTestCase
{
    #[RunInSeparateProcess]
    public function testItFailsToClearEntityManagerWhenDoctrinePersistenceIsNotInstalled(): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader): void {
                if ($class !== ManagerRegistry::class) {
                    $autoloader($class);
                }
            });
        }
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.build_dir' => \sys_get_temp_dir(),
            'kernel.environment' => 'test',
        ]));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Doctrine Persistence is required to clear entity manager on command execution.');

        new EasyScheduleBundle()
            ->getContainerExtension()?->load([
                [
                    'clear_entity_manager_on_command_execution' => true,
                ],
            ], $container);
    }
}
