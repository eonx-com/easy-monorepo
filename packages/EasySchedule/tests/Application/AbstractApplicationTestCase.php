<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Application;

use Carbon\Carbon;
use EonX\EasySchedule\Schedule\ScheduleInterface;
use EonX\EasySchedule\Tests\Fixture\App\Application\ThrowableCollectingApplication;
use EonX\EasySchedule\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Filesystem\Filesystem;

abstract class AbstractApplicationTestCase extends KernelTestCase
{
    use ContainerServiceTrait;

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $var = __DIR__ . '/../Fixture/app/var';

        if ($filesystem->exists($var)) {
            $filesystem->remove($var);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-01-05 12:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    protected static function createConsoleApplication(): ThrowableCollectingApplication
    {
        /** @var \Symfony\Component\HttpKernel\KernelInterface $kernel */
        $kernel = self::$kernel;

        return new ThrowableCollectingApplication($kernel);
    }

    protected static function getKernelClass(): string
    {
        return ApplicationKernel::class;
    }

    protected static function getSchedule(): ScheduleInterface
    {
        return self::getService(ScheduleInterface::class);
    }

    protected static function runSchedule(?ThrowableCollectingApplication $application = null): string
    {
        $application ??= self::createConsoleApplication();
        $application->setAutoExit(false);
        $applicationTester = new ApplicationTester($application);

        $applicationTester->run([
            'command' => 'schedule:run',
        ]);

        $applicationTester->assertCommandIsSuccessful();

        return $applicationTester->getDisplay(true);
    }
}
