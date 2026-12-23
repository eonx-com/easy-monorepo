<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\Bundle;

use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyApiPlatform\Bundle\Enum\ConfigParam;
use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\CustomPaginator\ApiResource\Category;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\HttpFoundation\Response;

final class EasyApiPlatformBundleTest extends AbstractApplicationTestCase
{
    protected function setUp(): void {}

    /**
     * @see packages/EasyApiPlatform/tests/Fixture/app/config/packages/easy_error_handler_integration_disabled
     */
    public function testErrorResponseHasNoViolationsWhenEasyErrorHandlerIntegrationIsDisabled(): void
    {
        self::setUpClient(['environment' => 'easy_error_handler_integration_disabled']);

        $response = $this->requestWithInvalidData();

        $responseData = self::getResponseData($response);
        self::assertSame(422, $response->getStatusCode());
        self::assertSame(0, $responseData['custom_code']);
        self::assertArrayNotHasKey('custom_violations', $responseData);
    }

    /**
     * @see packages/EasyApiPlatform/tests/Fixture/app/config/packages/easy_error_handler_not_installed_with_its_option
     */
    #[RunInSeparateProcess]
    public function testItFailsWhenOptionOfNotInstalledEasyErrorHandlerIsSet(): void
    {
        self::hideEasyErrorHandler();

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Unrecognized option "easy_error_handler" under "easy_api_platform".');

        self::setUpClient(['environment' => 'easy_error_handler_not_installed_with_its_option']);
    }

    /**
     * @see packages/EasyApiPlatform/tests/Fixture/app/config/packages/invalid_validation_error_code
     */
    public function testItFailsWhenValidationErrorCodeIsInvalid(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('The validation_error_code must be an int, string, or BackedEnum.');

        self::setUpClient(['environment' => 'invalid_validation_error_code']);
    }

    /**
     * @see packages/EasyApiPlatform/tests/Fixture/app/config/bundles.php
     */
    public function testItSucceedsWhenEasyErrorHandlerBundleIsNotEnabled(): void
    {
        self::setUpClient(['environment' => 'no_easy_error_handler_bundle']);

        $response = $this->requestCategory();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Some category', self::getResponseData($response)['title']);
        self::assertFalse(self::getContainer()->hasParameter(ConfigParam::EasyErrorHandlerValidationErrorCode->value));
    }

    /**
     * @see packages/EasyApiPlatform/tests/Fixture/app/config/bundles.php
     */
    #[RunInSeparateProcess]
    public function testItSucceedsWhenEasyErrorHandlerIsNotInstalled(): void
    {
        self::hideEasyErrorHandler();

        self::setUpClient(['environment' => 'easy_error_handler_not_installed']);

        $response = $this->requestCategory();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Some category', self::getResponseData($response)['title']);
    }

    /**
     * @see packages/EasyApiPlatform/tests/Fixture/app/config/packages/easy_api_platform.php
     */
    public function testValidationErrorCodeIsNotUsedByDefault(): void
    {
        self::setUpClient(['environment' => 'default_config']);

        $response = $this->requestWithInvalidData();

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(0, self::getResponseData($response)['custom_code']);
    }

    /**
     * @see packages/EasyApiPlatform/tests/Fixture/app/config/packages/string_validation_error_code
     */
    public function testValidationErrorCodeIsUsedAsIsWhenItIsString(): void
    {
        self::setUpClient(['environment' => 'string_validation_error_code']);

        $response = $this->requestWithInvalidData();

        self::assertSame(400, $response->getStatusCode());
        self::assertSame('some-error-code', self::getResponseData($response)['custom_code']);
    }

    private static function hideEasyErrorHandler(): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader): void {
                if (\str_starts_with($class, 'EonX\EasyErrorHandler\\') === false) {
                    $autoloader($class);
                }
            });
        }
    }

    private function requestCategory(): Response
    {
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $entityManager->persist(new Category()->setTitle('Some category'));
        $entityManager->flush();

        return self::request('GET', '/categories/1');
    }

    private function requestWithInvalidData(): Response
    {
        return self::request('POST', '/books', [
            'json' => [
                'description' => 'some description',
                'printingHouse' => '/printing-houses/1',
                'weight' => 11,
            ],
        ]);
    }
}
