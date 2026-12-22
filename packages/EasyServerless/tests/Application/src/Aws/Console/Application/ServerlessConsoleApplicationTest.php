<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\Aws\Console\Application;

use EonX\EasyServerless\Aws\Console\Application\ServerlessConsoleApplication;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Symfony\Component\Console\Tester\ApplicationTester;

final class ServerlessConsoleApplicationTest extends AbstractApplicationTestCase
{
    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testRunFormatsOutputInLambda(): void
    {
        $output = self::runSomeCommand('test');

        /** @var array{channel: string, message: string} $record */
        $record = \json_decode($output, true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('Some output', $record['message']);
        self::assertSame('easy-serverless.console.json_output', $record['channel']);
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testRunKeepsOutputInLambdaWhenConsoleIsDisabled(): void
    {
        $output = self::runSomeCommand('test_features_disabled');

        self::assertSame("Some output\n", $output);
    }

    public function testRunKeepsOutputOutsideLambda(): void
    {
        $output = self::runSomeCommand('test');

        self::assertSame("Some output\n", $output);
    }

    private static function runSomeCommand(string $environment): string
    {
        $application = new ServerlessConsoleApplication(self::createKernel([
            'environment' => $environment,
        ]));
        $application->setAutoExit(false);
        $applicationTester = new ApplicationTester($application);

        $applicationTester->run([
            'command' => 'app:some-command',
        ]);

        $applicationTester->assertCommandIsSuccessful();

        return $applicationTester->getDisplay(true);
    }
}
