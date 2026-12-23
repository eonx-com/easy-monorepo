<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Fixture\Server;

use Composer\InstalledVersions;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;
use Symfony\Component\Process\PhpProcess;

/**
 * The coroutine PDO pool supports only MySQL and PostgreSQL, and no database server runs in CI. This server speaks
 * the MySQL text protocol and executes the queries in SQLite. It runs in its own process, because PDO blocks.
 */
final readonly class MySqlServer
{
    private const int CAPABILITIES = 0x000AA28D;

    private const int COMMAND_QUERY = 3;

    private const int COMMAND_QUIT = 1;

    private const array PASSWORDS = [
        'aws-user' => 'some-token',
        'root' => '',
        'some-user' => 'some-password',
    ];

    private const string SALT = '12345678901234567890';

    private const string SCRIPT = <<<'PHP'
        <?php
        error_reporting(E_ALL & ~E_DEPRECATED);
        require 'vendor/autoload.php';

        \EonX\EasySwoole\Tests\Fixture\Server\MySqlServer::serve();
        PHP;

    private const int STATUS_AUTOCOMMIT = 2;

    private const int STATUS_IN_TRANSACTION = 1;

    private function __construct(
        private PhpProcess $process,
        private int $port,
    ) {}

    public static function serve(): void
    {
        $databaseFilename = (string) \tempnam(\sys_get_temp_dir(), 'easy-swoole-mysql');
        \register_shutdown_function(static fn(): bool => \unlink($databaseFilename));
        \pcntl_async_signals(true);
        \pcntl_signal(\SIGTERM, static fn(): never => exit(0));
        $server = \stream_socket_server('tcp://127.0.0.1:0');

        if ($server === false) {
            throw new RuntimeException('The MySQL server cannot start.');
        }

        echo \explode(':', (string) \stream_socket_get_name($server, false))[1] . \PHP_EOL;

        $clients = [];
        $parentPid = \posix_getppid();

        while (\posix_getppid() === $parentPid) {
            $read = [$server, ...\array_column($clients, 'socket')];
            $write = null;
            $except = null;

            if ((int) @\stream_select($read, $write, $except, 1) === 0) {
                continue;
            }

            foreach ($read as $socket) {
                if ($socket === $server) {
                    $client = \stream_socket_accept($server);

                    if ($client !== false && self::authenticate($client)) {
                        $clients[(int) $client] = [
                            'isShutdown' => false,
                            'pdo' => new PDO('sqlite:' . $databaseFilename),
                            'socket' => $client,
                        ];
                    }

                    continue;
                }

                if (self::handleCommand($socket, $clients[(int) $socket]) === false) {
                    unset($clients[(int) $socket]);
                    \fclose($socket);
                }
            }
        }
    }

    public static function start(): self
    {
        $process = new PhpProcess(self::SCRIPT, InstalledVersions::getRootPackage()['install_path']);
        $process->setTimeout(null);
        $process->start();
        $process->waitUntil(static fn(string $type, string $output): bool => \str_contains($output, \PHP_EOL));

        if ($process->isRunning() === false) {
            throw new RuntimeException($process->getErrorOutput());
        }

        return new self($process, (int) $process->getOutput());
    }

    public function getPort(): int
    {
        return $this->port;
    }

    public function stop(): void
    {
        $this->process->stop();
    }

    /**
     * @param resource $socket
     */
    private static function authenticate($socket): bool
    {
        self::sendPacket($socket, 0, \implode('', [
            "\x0a8.4.5\0",
            \pack('V', 1),
            \substr(self::SALT, 0, 8) . "\0",
            \pack('v', self::CAPABILITIES & 0xFFFF),
            \pack('C', 45),
            \pack('v', self::STATUS_AUTOCOMMIT),
            \pack('v', self::CAPABILITIES >> 16),
            \pack('C', 21),
            \str_repeat("\0", 10),
            \substr(self::SALT, 8) . "\0",
            "mysql_native_password\0",
        ]));
        // The user name comes after the 32 bytes with the capabilities, the packet size and the charset
        [$user, $response] = [...\explode("\0", \substr((string) self::readPacket($socket), 32), 2), ''];
        $password = self::PASSWORDS[$user] ?? null;

        if (
            $password === null
            || \str_starts_with($response, self::encodeString(self::scrambleNativePassword($password))) === false
        ) {
            self::sendError($socket, 1045, '28000', 'Access denied', 2);
            \fclose($socket);

            return false;
        }

        self::sendPacket($socket, 2, self::createOkPacket(self::STATUS_AUTOCOMMIT));

        return true;
    }

    private static function createColumnPacket(string $name, int $type): string
    {
        return \implode('', [
            ...\array_map(self::encodeString(...), ['def', '', '', '', $name, $name]),
            "\x0c",
            \pack('v', 45),
            \pack('V', 1024),
            \pack('C', $type),
            \pack('v', 0),
            "\0\0\0",
        ]);
    }

    private static function createOkPacket(int $status, int $affectedRows = 0, int $lastInsertId = 0): string
    {
        return "\0" . \pack('CCvv', $affectedRows, $lastInsertId, $status, 0);
    }

    private static function encodeString(?string $value): string
    {
        return $value === null ? "\xfb" : \pack('C', \strlen($value)) . $value;
    }

    /**
     * @param resource $socket
     * @param array{isShutdown: bool, pdo: \PDO} $client
     */
    private static function handleCommand($socket, array &$client): bool
    {
        $packet = self::readPacket($socket);
        $command = $packet === null ? self::COMMAND_QUIT : \ord($packet[0]);
        $sql = \substr((string) $packet, 1);

        if ($command === self::COMMAND_QUIT || $sql === 'KILL CONNECTION_ID()') {
            return false;
        }

        $client['isShutdown'] = $client['isShutdown'] || $sql === 'SHUTDOWN';

        if ($client['isShutdown']) {
            self::sendError($socket, 1053, '08S01', 'Server shutdown in progress');

            return true;
        }

        try {
            self::sendResult($socket, $client['pdo'], $command === self::COMMAND_QUERY ? $sql : '');
        } catch (PDOException $exception) {
            self::sendError($socket, 1064, '42000', $exception->getMessage());
        }

        return true;
    }

    /**
     * @param resource $socket
     */
    private static function readPacket($socket): ?string
    {
        $header = (string) \stream_get_contents($socket, 4);

        if (\strlen($header) < 4) {
            return null;
        }

        /** @var array{1: int} $length */
        $length = \unpack('V', \substr($header, 0, 3) . "\0");

        return (string) \stream_get_contents($socket, $length[1]);
    }

    private static function scrambleNativePassword(string $password): string
    {
        if ($password === '') {
            return '';
        }

        $hash = \sha1($password, true);

        return $hash ^ \sha1(self::SALT . \sha1($hash, true), true);
    }

    /**
     * @param resource $socket
     */
    private static function sendError(
        $socket,
        int $code,
        string $sqlState,
        string $message,
        int $sequence = 1,
    ): void {
        self::sendPacket($socket, $sequence, "\xff" . \pack('v', $code) . '#' . $sqlState . $message);
    }

    /**
     * @param resource $socket
     */
    private static function sendPacket($socket, int $sequence, string $payload): void
    {
        \fwrite($socket, \substr(\pack('V', \strlen($payload)), 0, 3) . \pack('C', $sequence) . $payload);
    }

    /**
     * @param resource $socket
     */
    private static function sendResult($socket, PDO $pdo, string $sql): void
    {
        $sql = \str_replace(["_binary'", 'START TRANSACTION'], ["'", 'BEGIN'], $sql);
        $isSqliteQuery = $sql !== '' && \str_starts_with($sql, 'SET ') === false;
        $statement = $isSqliteQuery ? $pdo->query($sql) : null;
        $status = $pdo->inTransaction()
            ? self::STATUS_IN_TRANSACTION
            : self::STATUS_AUTOCOMMIT;

        if ($statement === null || $statement === false || $statement->columnCount() === 0) {
            self::sendPacket($socket, 1, self::createOkPacket(
                $status,
                $statement instanceof PDOStatement ? $statement->rowCount() : 0,
                (int) $pdo->lastInsertId()
            ));

            return;
        }

        /** @var list<list<int|string|null>> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_NUM);
        $columnCount = $statement->columnCount();
        $sequence = 1;
        self::sendPacket($socket, $sequence++, \pack('C', $columnCount));

        for ($index = 0; $index < $columnCount; $index++) {
            /** @var array{name: string} $column */
            $column = $statement->getColumnMeta($index);
            self::sendPacket($socket, $sequence++, self::createColumnPacket(
                $column['name'],
                \is_int($rows[0][$index] ?? null) ? 8 : 253
            ));
        }

        self::sendPacket($socket, $sequence++, "\xfe" . \pack('vv', 0, $status));

        foreach ($rows as $row) {
            $values = \array_map(
                static fn(int|string|null $value): string => self::encodeString(
                    $value === null ? null : (string) $value
                ),
                $row
            );
            self::sendPacket($socket, $sequence++, \implode('', $values));
        }

        self::sendPacket($socket, $sequence, "\xfe" . \pack('vv', 0, $status));
    }
}
