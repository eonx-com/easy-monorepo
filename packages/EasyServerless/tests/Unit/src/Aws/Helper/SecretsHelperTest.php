<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Aws\Helper;

use AsyncAws\Core\Credentials\NullProvider;
use AsyncAws\SecretsManager\SecretsManagerClient;
use EonX\EasyServerless\Aws\Helper\SecretsHelper;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SecretsHelperTest extends AbstractUnitTestCase
{
    private const array SECRETS = [
        'first' => '{"SOME_FIRST_AWS_SECRET":"first-aws-value"}',
        'not-json' => 'not a json',
        'second' => '{"SOME_SECOND_AWS_SECRET":"second-aws-value"}',
    ];

    private const string SECRET_DIR = __DIR__ . '/../../../../Fixture/secret';

    private array $env = [];

    private array $server = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->env = $_ENV;
        $this->server = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_ENV = $this->env;
        $_SERVER = $this->server;
        self::setSecretsManagerClient(null);

        parent::tearDown();
    }

    /**
     * @see testLoadFromJsonFilesSucceeds
     */
    public static function provideDirs(): iterable
    {
        yield 'with prefix' => [
            'resolve:json_files:' . self::SECRET_DIR . '/first, ,' . self::SECRET_DIR . '/second',
        ];

        yield 'without prefix' => [self::SECRET_DIR . '/first,' . self::SECRET_DIR . '/second'];
    }

    /**
     * @see testLoadFromSecretsManagerSucceeds
     */
    public static function provideParamNames(): iterable
    {
        yield 'several secrets' => [
            'first, ,second',
            [['SecretId' => 'first'], ['SecretId' => 'second']],
            [
                'SOME_FIRST_AWS_SECRET' => 'first-aws-value',
                'SOME_SECOND_AWS_SECRET' => 'second-aws-value',
            ],
        ];

        yield 'with prefix' => [
            'resolve:secrets_manager:first',
            [['SecretId' => 'first']],
            ['SOME_FIRST_AWS_SECRET' => 'first-aws-value'],
        ];

        yield 'with version' => [
            'first:some-version',
            [['SecretId' => 'first', 'VersionId' => 'some-version']],
            ['SOME_FIRST_AWS_SECRET' => 'first-aws-value'],
        ];
    }

    #[DataProvider('provideDirs')]
    public function testLoadFromJsonFilesSucceeds(string $dir): void
    {
        SecretsHelper::loadFromJsonFiles($dir);

        self::assertSame('first-value', $_ENV['SOME_FIRST_SECRET']);
        self::assertSame('first-value', $_SERVER['SOME_FIRST_SECRET']);
        self::assertSame(['key' => 'nested-value'], $_ENV['SOME_NESTED_SECRET']);
        self::assertSame('second-value', $_ENV['SOME_SECOND_SECRET']);
        self::assertSame('third-value', $_ENV['SOME_THIRD_SECRET']);
    }

    public function testLoadFromSecretsManagerIgnoresSecretThatIsNotJson(): void
    {
        $requests = [];
        self::setSecretsManagerClient(self::createSecretsManagerClient($requests));
        $env = $_ENV;

        SecretsHelper::loadFromSecretsManager('not-json');

        self::assertCount(1, $requests);
        self::assertSame($env, $_ENV);
    }

    #[DataProvider('provideParamNames')]
    public function testLoadFromSecretsManagerSucceeds(
        string $paramName,
        array $expectedRequests,
        array $expectedSecrets,
    ): void {
        $requests = [];
        self::setSecretsManagerClient(self::createSecretsManagerClient($requests));
        $env = $_ENV;
        $server = $_SERVER;

        SecretsHelper::loadFromSecretsManager($paramName);

        self::assertSame($expectedRequests, $requests);
        self::assertSame([...$env, ...$expectedSecrets], $_ENV);
        self::assertSame([...$server, ...$expectedSecrets], $_SERVER);
    }

    /**
     * @param array<array<string, string>> $requests
     */
    private static function createSecretsManagerClient(array &$requests): SecretsManagerClient
    {
        return new SecretsManagerClient(
            ['region' => 'ap-southeast-2'],
            new NullProvider(),
            new MockHttpClient(
                static function (string $method, string $url, array $options) use (&$requests): MockResponse {
                    self::assertSame('https://secretsmanager.ap-southeast-2.amazonaws.com/', $url);
                    /** @var array<string, string> $request */
                    $request = \json_decode((string) $options['body'], true, flags: \JSON_THROW_ON_ERROR);
                    $requests[] = $request;

                    return new MockResponse(\json_encode([
                        'SecretString' => self::SECRETS[$request['SecretId']],
                    ], \JSON_THROW_ON_ERROR));
                }
            )
        );
    }

    private static function setSecretsManagerClient(?SecretsManagerClient $secretsManagerClient): void
    {
        new ReflectionProperty(SecretsHelper::class, 'secretsManager')->setValue(null, $secretsManagerClient);
    }
}
