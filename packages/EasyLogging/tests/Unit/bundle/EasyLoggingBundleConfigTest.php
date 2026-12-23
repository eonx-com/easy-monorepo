<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\Bundle;

use Bugsnag\Client;
use EonX\EasyLogging\Bundle\EasyLoggingBundle;
use EonX\EasyLogging\Tests\Stub\Bundle\HandlerIdBundleStub;
use EonX\EasyLogging\Tests\Stub\Kernel\KernelStub;
use EonX\EasyLogging\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyUtils\Bundle\EasyUtilsBundle;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Component\Config\Definition\Exception\InvalidTypeException;

final class EasyLoggingBundleConfigTest extends AbstractUnitTestCase
{
    private const string FIXTURE_DIR = __DIR__ . '/../../Fixture/config/';

    public function testItLogsToBugsnagAndHandlerWithIdOfOtherBundle(): void
    {
        $kernel = new KernelStub(
            configs: [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_client_alias.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'monolog_handler_id_of_other_bundle.php',
            ],
            bundles: [
                new HandlerIdBundleStub(),
                new MonologBundle(),
                new EasyUtilsBundle(),
                new EasyLoggingBundle(),
            ],
            environment: 'test_handler_id_of_other_bundle'
        );
        $kernel->boot();
        $container = $kernel->getContainer();
        /** @var \Psr\Log\LoggerInterface $logger */
        $logger = $container->get('logger');

        $logger->warning('some-message');

        /** @var \Monolog\Handler\TestHandler $handler */
        $handler = $container->get('some-handler');
        self::assertTrue($handler->hasWarning('some-message'));
        /** @var \Bugsnag\Client $client */
        $client = $container->get('app.bugsnag_client');
        self::assertCount(1, self::getReports($client));
    }

    public function testItLogsToBugsnagHandlerOfApplicationDeclaredAfterOtherHandler(): void
    {
        $kernel = new KernelStub(
            configs: [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_client_alias.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_declared_by_app_after_other_handler.php',
            ],
            environment: 'test_bugsnag_handler_after_other_handler'
        );
        $kernel->boot();
        $container = $kernel->getContainer();
        /** @var \Psr\Log\LoggerInterface $appLogger */
        $appLogger = $container->get('logger');
        /** @var \Psr\Log\LoggerInterface $otherLogger */
        $otherLogger = $container->get('monolog.logger.other');

        $appLogger->warning('some-app-message');
        $otherLogger->warning('some-other-message');

        /** @var \Bugsnag\Client $client */
        $client = $container->get('app.bugsnag_client');
        $reports = self::getReports($client);
        self::assertCount(1, $reports);
        self::assertSame('some-other-message', $reports[0]->getName());
    }

    public function testItLogsToBugsnagWhenHandlerConfigIsNull(): void
    {
        $kernel = new KernelStub(
            configs: [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_client_alias.php',
                self::FIXTURE_DIR . 'bugsnag_handler_null.php',
            ],
            environment: 'test_bugsnag_handler_null'
        );
        $kernel->boot();
        $container = $kernel->getContainer();
        /** @var \Psr\Log\LoggerInterface $logger */
        $logger = $container->get('logger');

        $logger->warning('some-message');

        /** @var \Bugsnag\Client $client */
        $client = $container->get('app.bugsnag_client');
        self::assertCount(1, self::getReports($client));
    }

    public function testItMasksSensitiveDataInJsonLog(): void
    {
        $kernel = new KernelStub(
            configs: [self::FIXTURE_DIR . 'monolog_json_stream_handler.php'],
            environment: 'test_json_stream_handler'
        );
        $kernel->boot();
        /** @var \Psr\Log\LoggerInterface $logger */
        $logger = $kernel->getContainer()
            ->get('logger');

        $logger->warning('some-message', [
            'password' => 'some-context-secret',
            'some-key' => 'some-value',
        ]);

        /** @var array{context: array, datetime: string, extra: array, message: string} $log */
        $log = \json_decode(
            (string) \file_get_contents($kernel->getLogDir() . '/some-log.json'),
            true,
            flags: \JSON_THROW_ON_ERROR
        );
        self::assertSame('some-message', $log['message']);
        self::assertSame([
            'password' => '*REDACTED*',
            'some-key' => 'some-value',
        ], $log['context']);
        self::assertSame([
            'password' => '*REDACTED*',
        ], $log['extra']);
        self::assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/',
            $log['datetime']
        );
    }

    public function testItThrowsExceptionWhenBugsnagHandlerLevelIsInvalid(): void
    {
        $kernel = new KernelStub(
            configs: [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler_invalid_level.php',
            ],
            environment: 'test_bugsnag_invalid_level'
        );

        $this->expectException(InvalidTypeException::class);
        $this->expectExceptionMessage(
            'Invalid type for path "easy_logging.bugsnag_handler.level". Expected "int"'
        );

        $kernel->boot();
    }

    public function testItUsesBugsnagSeverityResolverOfApplication(): void
    {
        $kernel = new KernelStub(
            configs: [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_client_alias.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_severity_resolver.php',
            ],
            environment: 'test_bugsnag_severity_resolver'
        );
        $kernel->boot();
        $container = $kernel->getContainer();
        /** @var \Psr\Log\LoggerInterface $logger */
        $logger = $container->get('logger');

        $logger->error('some-message');

        /** @var \Bugsnag\Client $client */
        $client = $container->get('app.bugsnag_client');
        $reports = self::getReports($client);
        self::assertCount(1, $reports);
        self::assertSame('info', $reports[0]->getSeverity());
    }

    /**
     * @return \Bugsnag\Report[]
     */
    private static function getReports(Client $client): array
    {
        /** @var object $clientHttp */
        $clientHttp = self::getPrivatePropertyValue($client, 'http');
        /** @var \Bugsnag\Report[] $reports */
        $reports = self::getPrivatePropertyValue($clientHttp, 'queue');

        return $reports;
    }
}
