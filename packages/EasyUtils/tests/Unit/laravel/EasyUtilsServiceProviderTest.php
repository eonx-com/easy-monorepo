<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Laravel;

use EonX\EasyUtils\Common\Trimmer\StringTrimmerInterface;
use EonX\EasyUtils\CreditCard\Validator\CreditCardNumberValidatorInterface;
use EonX\EasyUtils\Csv\Parser\CsvWithHeadersParserInterface;
use EonX\EasyUtils\Csv\Provider\FromFileCsvContentsProvider;
use EonX\EasyUtils\Laravel\EasyUtilsServiceProvider;
use EonX\EasyUtils\SensitiveData\Sanitizer\SensitiveDataSanitizerInterface;
use EonX\EasyUtils\Tests\Fixture\App\ValueObject\Customer;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class EasyUtilsServiceProviderTest extends AbstractUnitTestCase
{
    use LaravelTestCaseTrait;

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Application::setInstance();

        parent::tearDown();
    }

    /**
     * @see testStringTrimmerTrimsRequestData
     */
    public static function provideStringTrimmerConfigs(): iterable
    {
        yield 'Disabled by default' => [
            'config' => [],
            'expectedResult' => [
                'name' => ' Nathan ',
                'password' => ' secret ',
            ],
        ];

        yield 'Enabled' => [
            'config' => [
                'easy-utils.string_trimmer.enabled' => true,
            ],
            'expectedResult' => [
                'name' => 'Nathan',
                'password' => 'secret',
            ],
        ];

        yield 'Enabled with except keys' => [
            'config' => [
                'easy-utils.string_trimmer.enabled' => true,
                'easy-utils.string_trimmer.except_keys' => ['password'],
            ],
            'expectedResult' => [
                'name' => 'Nathan',
                'password' => ' secret ',
            ],
        ];
    }

    public function testBootSucceedsWhenStringTrimmerIsEnabledWithoutHttpKernel(): void
    {
        $app = $this->getApplication([
            'easy-utils.string_trimmer.enabled' => true,
        ]);

        $app->boot();

        self::assertTrue($app->bound(StringTrimmerInterface::class));
        self::assertFalse($app->bound(HttpKernelContract::class));
    }

    public function testConfigFileIsPublished(): void
    {
        $app = $this->getApplication();

        $app->boot();
        $result = ServiceProvider::pathsToPublish(EasyUtilsServiceProvider::class);

        self::assertSame(
            [
                \dirname(__DIR__, 3) . '/laravel/config/easy-utils.php' => $app->basePath('config/easy-utils.php'),
            ],
            $result
        );
    }

    public function testCreditCardNumberValidatorIsRegistered(): void
    {
        $sut = $this->getApplication()
            ->make(CreditCardNumberValidatorInterface::class);

        $result = $sut->isCreditCardNumberValid('4242 4242 4242 4242');

        self::assertTrue($result);
    }

    public function testCsvWithHeadersParserIsRegistered(): void
    {
        $sut = $this->getApplication()
            ->make(CsvWithHeadersParserInterface::class);

        $result = $sut->parse(new FromFileCsvContentsProvider(__DIR__ . '/../../Fixture/Csv/ignore_case.csv'));

        self::assertSame(
            [
                [
                    'requiredheader' => 'value1',
                    'secondheader' => 'value2',
                    'third_header' => 'value3',
                ],
            ],
            [...$result]
        );
    }

    public function testSensitiveDataSanitizerDoesNotMaskDefaultKeysWhenTheyAreDisabled(): void
    {
        $sut = $this->getApplication([
            'easy-utils.sensitive_data.keys_to_mask' => ['customer_reference'],
            'easy-utils.sensitive_data.mask_pattern' => '[hidden]',
            'easy-utils.sensitive_data.use_default_keys_to_mask' => false,
        ])
            ->make(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize([
            'customer_reference' => 'some-reference',
            'password' => 'secret',
        ]);

        self::assertSame(
            [
                'customer_reference' => '[hidden]',
                'password' => 'secret',
            ],
            $result
        );
    }

    #[WithEnvironmentVariable('EASY_UTILS_SENSITIVE_DATA_ENABLED', 'false')]
    public function testSensitiveDataSanitizerIsDisabledByEnvironmentVariable(): void
    {
        $result = $this->getApplication()
            ->bound(SensitiveDataSanitizerInterface::class);

        self::assertFalse($result);
    }

    public function testSensitiveDataSanitizerIsNotRegisteredWhenItIsDisabled(): void
    {
        $app = $this->getApplication([
            'easy-utils.sensitive_data.enabled' => false,
        ]);

        $result = $app->bound(SensitiveDataSanitizerInterface::class);

        self::assertFalse($result);
    }

    public function testSensitiveDataSanitizerKeepsCardNumberWithoutDefaultStringSanitizers(): void
    {
        $sut = $this->getApplication([
            'easy-utils.sensitive_data.mask_pattern' => '*REDACTED*',
            'easy-utils.sensitive_data.use_default_string_sanitizers' => false,
        ])
            ->make(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize([
            'note' => 'Card 4242424242424242',
            'password' => 'secret',
        ]);

        self::assertSame(
            [
                'note' => 'Card 4242424242424242',
                'password' => '*REDACTED*',
            ],
            $result
        );
    }

    public function testSensitiveDataSanitizerKeepsObjectWithoutDefaultObjectTransformers(): void
    {
        $customer = new Customer('Nathan', 'secret');
        $sut = $this->getApplication([
            'easy-utils.sensitive_data.mask_pattern' => '*REDACTED*',
            'easy-utils.sensitive_data.use_default_object_transformers' => false,
        ])
            ->make(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize($customer);

        self::assertSame($customer, $result);
    }

    public function testSensitiveDataSanitizerMasksJwtBeforeCardNumberInIt(): void
    {
        $sut = $this->getApplication()
            ->make(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize('Token eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxIn0.-4242424242424242- expired');

        self::assertSame('Token *REDACTED* expired', $result);
    }

    public function testSensitiveDataSanitizerUsesDefaults(): void
    {
        $sut = $this->getApplication()
            ->make(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize([
            'customer' => new Customer('Nathan', 'secret'),
            'note' => 'Card 4242424242424242',
        ]);

        self::assertSame(
            [
                'customer' => [
                    'name' => 'Nathan',
                    'password' => '*REDACTED*',
                ],
                'note' => 'Card 424242*REDACTED*4242',
            ],
            $result
        );
    }

    #[WithEnvironmentVariable('EASY_UTILS_STRING_TRIMMER_ENABLED', 'true')]
    public function testStringTrimmerIsEnabledByEnvironmentVariable(): void
    {
        $result = $this->getApplication()
            ->bound(StringTrimmerInterface::class);

        self::assertTrue($result);
    }

    #[DataProvider('provideStringTrimmerConfigs')]
    public function testStringTrimmerTrimsRequestData(array $config, array $expectedResult): void
    {
        $app = $this->getApplication($config);
        $app->singleton(HttpKernelContract::class, Kernel::class);
        $app->bootstrapWith([]);
        $app->boot();
        $app->make('router')
            ->post('/customers', static fn(Request $request): array => $request->all());
        $request = Request::create('/customers', Request::METHOD_POST, [
            'name' => ' Nathan ',
            'password' => ' secret ',
        ]);

        $response = $app->make(HttpKernelContract::class)
            ->handle($request);

        self::assertSame($expectedResult, \json_decode((string) $response->getContent(), true));
    }
}
