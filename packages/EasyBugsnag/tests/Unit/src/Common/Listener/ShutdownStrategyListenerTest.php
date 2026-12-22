<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Listener;

use Bugsnag\Client;
use EonX\EasyBugsnag\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;

final class ShutdownStrategyListenerTest extends AbstractUnitTestCase
{
    public function testReportIsSentOnConsoleTerminate(): void
    {
        $application = new Application(self::bootKernel());
        $application->setAutoExit(false);
        self::getService(Client::class)->notifyError('Some error', 'Some message');

        $application->run(new ArrayInput(['command' => 'about']), new NullOutput());

        self::assertCount(1, self::getService(RequestRecorder::class)->getReports());
    }

    public function testReportIsSentOnKernelTerminate(): void
    {
        /** @var \EonX\EasyBugsnag\Tests\Fixture\App\Kernel\ApplicationKernel $kernel */
        $kernel = self::bootKernel();
        $request = Request::create('/notify');
        $response = $kernel->handle($request);
        self::assertCount(0, self::getService(RequestRecorder::class)->getReports());

        $kernel->terminate($request, $response);

        self::assertCount(1, self::getService(RequestRecorder::class)->getReports());
    }

    public function testReportsAreSentWhileWorkerIsRunning(): void
    {
        $application = new Application(self::bootKernel(['environment' => 'worker_info']));
        self::getService(MessageBusInterface::class)->dispatch(new SomeMessage('some-message'));

        new CommandTester($application->find('messenger:consume'))
            ->execute(['receivers' => ['async'], '--limit' => 1, '--no-reset' => null, '--time-limit' => 10]);

        self::assertCount(1, self::getService(RequestRecorder::class)->getReports());
    }
}
