<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Subscriber;

use EonX\EasyBugsnag\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;

final class SessionTrackingMessengerSubscriberTest extends AbstractUnitTestCase
{
    public function testSessionsAreSentWhenWorkerProcessEnds(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            $kernel = new EonX\EasyBugsnag\Tests\Fixture\App\Kernel\ApplicationKernel('messenger_sessions', false);
            $kernel->boot();
            $container = $kernel->getContainer()->get('test.service_container');
            $recorder = $container->get(EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder::class);
            $messageBus = $container->get(Symfony\Component\Messenger\MessageBusInterface::class);
            $messageBus->dispatch(new EonX\EasyBugsnag\Tests\Fixture\App\Message\SomeMessage('first'));
            $messageBus->dispatch(new EonX\EasyBugsnag\Tests\Fixture\App\Message\SomeMessage('second'));
            $messageBus->dispatch(new EonX\EasyBugsnag\Tests\Fixture\App\Message\SomeMessage('third'));

            $application = new Symfony\Bundle\FrameworkBundle\Console\Application($kernel);
            $application->setAutoExit(false);
            $application->run(
                new Symfony\Component\Console\Input\ArrayInput([
                    'command' => 'messenger:consume',
                    'receivers' => ['async'],
                    '--limit' => 3,
                    '--no-reset' => null,
                    '--time-limit' => 10,
                ]),
                new Symfony\Component\Console\Output\NullOutput()
            );

            echo json_encode($recorder->getSentSessionCounts());
            register_shutdown_function(static function () use ($recorder): void {
                echo ' -> ' . json_encode($recorder->getSentSessionCounts());
            });
            PHP);

        self::assertSame('[1] -> [1,2]', $output);
    }
}
