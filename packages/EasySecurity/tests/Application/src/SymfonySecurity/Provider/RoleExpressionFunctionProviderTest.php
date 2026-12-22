<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application\SymfonySecurity\Provider;

use EonX\EasySecurity\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySecurity\Tests\Fixture\App\Configurator\ApiKeySecurityContextConfigurator;
use EonX\EasySecurity\Tests\Fixture\App\Enum\AnotherRole;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;

final class RoleExpressionFunctionProviderTest extends AbstractApplicationTestCase
{
    /**
     * @see packages/EasySecurity/tests/Fixture/app/config/services_test_logger_service.php
     */
    public function testItLogsLocationWithoutRole(): void
    {
        self::requestWithApiKey(
            self::createClient([
                'environment' => 'test_logger_service',
            ]),
            '/api/role',
            ApiKeySecurityContextConfigurator::API_KEY_FULL
        );

        $message = \sprintf('Constant "%s::Manager" not found', AnotherRole::class);
        $records = \array_values(\array_filter(
            self::getService(TestHandler::class)->getRecords(),
            static fn(LogRecord $record): bool => $record->message === $message
        ));
        self::assertCount(1, $records);
        self::assertSame('security', $records[0]->channel);
    }
}
