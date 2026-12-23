<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Fixture\Server;

use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

final class AwsServer
{
    private const string ASSUME_ROLE_RESPONSE = <<<'XML'
        <AssumeRoleResponse xmlns="https://sts.amazonaws.com/doc/2011-06-15/">
            <AssumeRoleResult>
                <AssumedRoleUser>
                    <Arn>arn:aws:sts::123456789012:assumed-role/some-role/some-session</Arn>
                    <AssumedRoleId>some-role-id:some-session</AssumedRoleId>
                </AssumedRoleUser>
                <Credentials>
                    <AccessKeyId>some-role-key-id</AccessKeyId>
                    <SecretAccessKey>some-role-secret</SecretAccessKey>
                    <SessionToken>some-role-token</SessionToken>
                    <Expiration>2099-01-01T00:00:00Z</Expiration>
                </Credentials>
            </AssumeRoleResult>
        </AssumeRoleResponse>
        XML;

    private const string ROUTER = <<<'PHP'
        <?php
        $service = isset($_SERVER['HTTP_X_AMZ_TARGET']) ? 'cloudhsm' : 'sts';
        file_put_contents(__DIR__ . "/$service-request", json_encode([
            'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? '',
            'body' => file_get_contents('php://input'),
        ]));
        $response = json_decode(file_get_contents(__DIR__ . "/$service-response"), true);
        http_response_code($response['status']);
        header('Content-Type: ' . ($service === 'sts' ? 'text/xml' : 'application/x-amz-json-1.1'));
        echo $response['body'];
        PHP;

    private readonly Filesystem $filesystem;

    private ?Process $process = null;

    public function __construct(
        private readonly string $directory,
    ) {
        $this->filesystem = new Filesystem();
    }

    /**
     * @return array{authorization: string, body: string}
     */
    public function getRequest(string $service): array
    {
        /** @var array{authorization: string, body: string} $request */
        $request = \json_decode(
            $this->filesystem->readFile(\sprintf('%s/%s-request', $this->directory, $service)),
            true,
            flags: \JSON_THROW_ON_ERROR
        );

        return $request;
    }

    public function respond(string $service, int $status, string $body): void
    {
        $this->filesystem->dumpFile(
            \sprintf('%s/%s-response', $this->directory, $service),
            \json_encode(['body' => $body, 'status' => $status], \JSON_THROW_ON_ERROR)
        );
    }

    public function respondWithAssumedRole(): void
    {
        $this->respond('sts', 200, self::ASSUME_ROLE_RESPONSE);
    }

    public function start(): void
    {
        $router = $this->directory . '/router.php';
        $this->filesystem->dumpFile($router, self::ROUTER);
        $this->filesystem->dumpFile(
            $this->directory . '/credentials',
            "[default]\naws_access_key_id = some-profile-key-id\naws_secret_access_key = some-profile-secret\n"
        );
        $this->filesystem->dumpFile($this->directory . '/config', '');

        $this->process = new Process([(string) new PhpExecutableFinder()->find(), '-S', '127.0.0.1:0', $router]);
        $this->process->start();

        $url = null;
        $this->process->waitUntil(static function (string $type, string $output) use (&$url): bool {
            if (\preg_match('#\((http://[^)]+)\) started#', $output, $matches) === 1) {
                $url = $matches[1];
            }

            return $url !== null;
        });

        if ($url === null) {
            throw new RuntimeException('The AWS server did not start: ' . $this->process->getErrorOutput());
        }

        \putenv('AWS_ACCESS_KEY_ID=some-env-key-id');
        \putenv('AWS_CONFIG_FILE=' . $this->directory . '/config');
        \putenv('AWS_ENDPOINT_URL=' . $url);
        \putenv('AWS_SECRET_ACCESS_KEY=some-env-secret');
        \putenv('AWS_SHARED_CREDENTIALS_FILE=' . $this->directory . '/credentials');
    }

    public function stop(): void
    {
        $this->process?->stop();
    }
}
