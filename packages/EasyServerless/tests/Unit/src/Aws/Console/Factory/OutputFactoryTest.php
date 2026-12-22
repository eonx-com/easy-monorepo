<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Aws\Console\Factory;

use EonX\EasyServerless\Aws\Console\Factory\OutputFactory;
use EonX\EasyServerless\Aws\Console\Formatter\MonologJsonOutputMessageFormatter;
use EonX\EasyServerless\Aws\Console\Output\ConsoleOutput;
use EonX\EasyServerless\Aws\Console\Output\StreamOutput;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\ConsoleOutput as SymfonyConsoleOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Output\StreamOutput as SymfonyStreamOutput;

final class OutputFactoryTest extends AbstractUnitTestCase
{
    public function testCreateKeepsSettingsOfConsoleOutput(): void
    {
        $formatter = new OutputFormatter();
        $output = new SymfonyConsoleOutput(OutputInterface::VERBOSITY_VERBOSE, true, $formatter);

        $result = new OutputFactory()
            ->create($output);

        self::assertInstanceOf(ConsoleOutput::class, $result);
        self::assertSame(OutputInterface::VERBOSITY_VERBOSE, $result->getVerbosity());
        self::assertTrue($result->isDecorated());
        self::assertSame($formatter, $result->getFormatter());
    }

    public function testCreateKeepsSettingsOfStreamOutput(): void
    {
        /** @var resource $stream */
        $stream = \fopen('php://memory', 'w+');
        $formatter = new OutputFormatter();
        $output = new SymfonyStreamOutput($stream, OutputInterface::VERBOSITY_VERBOSE, true, $formatter);

        $result = new OutputFactory()
            ->create($output);

        self::assertInstanceOf(StreamOutput::class, $result);
        self::assertSame($stream, $result->getStream());
        self::assertSame(OutputInterface::VERBOSITY_VERBOSE, $result->getVerbosity());
        self::assertTrue($result->isDecorated());
        self::assertSame($formatter, $result->getFormatter());
    }

    public function testCreateReturnsConsoleOutputByDefault(): void
    {
        $result = new OutputFactory()
            ->create();

        self::assertInstanceOf(ConsoleOutput::class, $result);
        self::assertSame(OutputInterface::VERBOSITY_NORMAL, $result->getVerbosity());
    }

    public function testCreateReturnsSameOutputWithoutStream(): void
    {
        $output = new BufferedOutput();

        $result = new OutputFactory()
            ->create($output);

        self::assertSame($output, $result);
    }

    public function testCreateWritesUnchangedMessageWithoutMessageFormatter(): void
    {
        /** @var resource $stream */
        $stream = \fopen('php://memory', 'w+');

        new OutputFactory()
            ->create(new SymfonyStreamOutput($stream))
            ->write('Some message');

        \rewind($stream);
        self::assertSame('Some message', \stream_get_contents($stream));
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testErrorOutputOfConsoleOutputUsesMessageFormatter(): void
    {
        /** @var resource $stream */
        $stream = \fopen('php://memory', 'w+');
        /** @var \EonX\EasyServerless\Aws\Console\Output\ConsoleOutput $consoleOutput */
        $consoleOutput = new OutputFactory(new MonologJsonOutputMessageFormatter())
            ->create();
        $consoleOutput->setErrorOutput(new SymfonyStreamOutput($stream));

        $errorOutput = $consoleOutput->getErrorOutput();
        $errorOutput->write('Some error');

        \rewind($stream);
        self::assertInstanceOf(StreamOutput::class, $errorOutput);
        self::assertStringContainsString('"message":"Some error"', (string) \stream_get_contents($stream));
    }
}
