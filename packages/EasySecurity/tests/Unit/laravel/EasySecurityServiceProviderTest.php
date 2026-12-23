<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Laravel;

use EonX\EasyApiToken\Bundle\Enum\ConfigTag as EasyApiTokenConfigTag;
use EonX\EasyApiToken\Common\Decoder\ApiKeyDecoder;
use EonX\EasyApiToken\Common\Decoder\BasicAuthDecoder;
use EonX\EasyApiToken\Common\ValueObject\ApiKey;
use EonX\EasyBugsnag\Bundle\Enum\ConfigTag as EasyBugsnagConfigTag;
use EonX\EasyLogging\Laravel\EasyLoggingServiceProvider;
use EonX\EasySecurity\Bundle\Enum\ConfigServiceId;
use EonX\EasySecurity\Bundle\Enum\ConfigTag;
use EonX\EasySecurity\Common\Configurator\ApiTokenConfigurator;
use EonX\EasySecurity\Common\Configurator\DefaultSecurityContextConfigurator;
use EonX\EasySecurity\Common\Context\SecurityContext;
use EonX\EasySecurity\Common\Resolver\SecurityContextResolverInterface;
use EonX\EasySecurity\EasyBugsnag\Configurator\SecurityContextClientConfigurator;
use EonX\EasySecurity\Laravel\EasySecurityServiceProvider;
use EonX\EasySecurity\Tests\Fixture\App\Provider\SomeDecoderProvider;
use EonX\EasyUtils\Laravel\EasyUtilsServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;

final class EasySecurityServiceProviderTest extends AbstractLaravelTestCase
{
    public function testApiTokenConfiguratorUsesConfiguredTokenDecoder(): void
    {
        $app = $this->getApplication(null, [
            'easy-security' => [
                'token_decoder' => ApiKeyDecoder::class,
            ],
        ]);
        $app->tag(SomeDecoderProvider::class, [EasyApiTokenConfigTag::DecoderProvider->value]);
        $context = new SecurityContext();
        $request = new SymfonyRequest(server: [
            'HTTP_AUTHORIZATION' => 'Basic ' . \base64_encode('some-api-key'),
        ]);

        $app->make(ApiTokenConfigurator::class)
            ->configure($context, $request);

        self::assertEquals(new ApiKey('some-api-key'), $context->getToken());
    }

    public function testConfigFileIsPublished(): void
    {
        $app = $this->getApplication();
        $app->boot();

        $paths = ServiceProvider::pathsToPublish(EasySecurityServiceProvider::class);

        self::assertSame([$app->basePath('config/easy-security.php')], \array_values($paths));
        self::assertFileExists((string) \array_key_first($paths));
    }

    public function testDefaultConfig(): void
    {
        $app = $this->getApplication();

        $config = $app->make('config');

        self::assertSame([
            'easy_bugsnag' => true,
            'token_decoder' => null,
            'use_default_configurators' => true,
            'default_configurators_priority' => -100,
        ], $config->get('easy-security'));
        self::assertSame(-100, $app->make(ApiTokenConfigurator::class)->getPriority());
    }

    public function testDefaultConfiguratorsAreNotRegisteredWhenDisabled(): void
    {
        $app = $this->getApplication(null, [
            'easy-security' => [
                'use_default_configurators' => false,
            ],
        ]);

        self::assertFalse($app->bound(ApiTokenConfigurator::class));
        self::assertCount(0, $app->tagged(ConfigTag::ContextConfigurator->value));
    }

    public function testDefaultConfiguratorsAreRegisteredWithConfiguredPriority(): void
    {
        $app = $this->getApplication(null, [
            'easy-security' => [
                'default_configurators_priority' => 50,
            ],
        ]);

        self::assertSame(50, $app->make(ApiTokenConfigurator::class)->getPriority());
    }

    public function testEasyBugsnagConfiguratorIsNotRegisteredWhenDisabled(): void
    {
        $app = $this->getApplication(null, [
            'easy-security' => [
                'easy_bugsnag' => false,
            ],
        ]);

        self::assertFalse($app->bound(SecurityContextClientConfigurator::class));
    }

    public function testEasyBugsnagConfiguratorIsTaggedByDefault(): void
    {
        $app = $this->getApplication();

        $configurators = [...$app->tagged(EasyBugsnagConfigTag::ClientConfigurator->value)];

        self::assertCount(1, $configurators);
        self::assertInstanceOf(SecurityContextClientConfigurator::class, $configurators[0]);
    }

    public function testLoggerUsesSecurityChannelOfEasyLogging(): void
    {
        $app = $this->getApplication([EasyLoggingServiceProvider::class, EasyUtilsServiceProvider::class]);

        $logger = $app->make(ConfigServiceId::Logger->value);

        self::assertInstanceOf(Logger::class, $logger);
        self::assertSame('security', $logger->getName());
    }

    #[RunInSeparateProcess]
    public function testOptionalPackagesAreNotRequired(): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader): void {
                if (\preg_match('/^EonX\\\\(EasyBugsnag|EasyLogging)\\\\/', $class) !== 1) {
                    $autoloader($class);
                }
            });
        }
        $app = $this->getApplication();
        $logger = new NullLogger();
        $app->instance(LoggerInterface::class, $logger);

        self::assertSame($logger, $app->make(ConfigServiceId::Logger->value));
        self::assertFalse($app->bound(SecurityContextClientConfigurator::class));
    }

    public function testSanity(): void
    {
        $app = $this->getApplication(null, [
            'easy-security' => [
                'token_decoder' => BasicAuthDecoder::class,
            ],
        ]);

        $app->instance(Request::class, new SymfonyRequest([], [], [], [], [], [
            'HTTP_HOST' => 'eonx.com',
        ]));
        /** @var \EonX\EasySecurity\Common\Resolver\SecurityContextResolverInterface $result */
        $result = $app->make(SecurityContextResolverInterface::class)
            ->setConfigurator(new DefaultSecurityContextConfigurator());

        self::assertInstanceOf(SecurityContext::class, $result->resolveContext());
    }

    public function testSecurityContextResolverLogsMissingConfigurator(): void
    {
        $app = $this->getApplication();
        $logHandler = new TestHandler();
        $app->instance(ConfigServiceId::Logger->value, new Logger('test', [$logHandler]));

        $app->make(SecurityContextResolverInterface::class)
            ->resolveContext();

        self::assertTrue($logHandler->hasInfoThatContains('No security context configurator set on'));
    }
}
