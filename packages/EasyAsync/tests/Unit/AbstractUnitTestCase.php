<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit;

use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use EonX\EasyTest\Monolog\Processor\LogCollectorProcessor;
use EonX\EasyTest\Monolog\Trait\MonologTrait;
use Monolog\LogRecord;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Messenger\MessageBusInterface;

abstract class AbstractUnitTestCase extends KernelTestCase
{
    use ContainerServiceTrait;
    use MonologTrait;

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $varDir = __DIR__ . '/../Fixture/app/var';

        if ($filesystem->exists($varDir)) {
            $filesystem->remove($varDir);
        }
    }

    protected static function consumeMessages(?int $limit = null, ?int $timeLimit = null): void
    {
        /** @var \Symfony\Component\HttpKernel\KernelInterface $kernel */
        $kernel = self::$kernel;
        $command = new Application($kernel)
            ->find('messenger:consume');

        $input = [
            '--no-reset' => null,
            '--sleep' => '0.01',
            '--time-limit' => (string) ($timeLimit ?? 5),
            'receivers' => ['async'],
        ];

        if ($limit !== null) {
            $input['--limit'] = (string) $limit;
        }

        new CommandTester($command)
            ->execute($input);
    }

    protected static function dispatchMessages(object ...$messages): void
    {
        $messageBus = self::getService(MessageBusInterface::class);

        foreach ($messages as $message) {
            $messageBus->dispatch($message);
        }
    }

    /**
     * @return string[]
     */
    protected static function getAsyncLogMessages(): array
    {
        return \array_values(\array_map(
            static fn(LogRecord $record): string => $record->message,
            \array_filter(
                LogCollectorProcessor::getRecords(),
                static fn(LogRecord $record): bool => $record->channel === 'async'
            )
        ));
    }

    protected static function getKernelClass(): string
    {
        return ApplicationKernel::class;
    }

    protected static function getOpenConnection(?string $name = null): Connection
    {
        /** @var \Doctrine\DBAL\Connection $connection */
        $connection = self::getService(ManagerRegistry::class)->getConnection($name);
        $connection->executeQuery('SELECT 1');

        return $connection;
    }

    protected static function hideClass(string $hiddenClass): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader, $hiddenClass): void {
                if ($class !== $hiddenClass) {
                    $autoloader($class);
                }
            });
        }
    }
}
