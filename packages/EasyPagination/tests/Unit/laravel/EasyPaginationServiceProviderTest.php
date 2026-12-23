<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Laravel;

use EonX\EasyPagination\Laravel\EasyPaginationServiceProvider;
use EonX\EasyPagination\Laravel\Listeners\PaginationFromRequestListener;
use EonX\EasyPagination\Provider\PaginationProviderInterface;
use EonX\EasyPagination\Resolver\DefaultPaginationResolver;
use EonX\EasyPagination\Resolver\FromHttpFoundationRequestPaginationResolver;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Symfony\Component\HttpFoundation\Request;

final class EasyPaginationServiceProviderTest extends AbstractLaravelTestCase
{
    /**
     * @see testItRegistersDefaultResolver
     */
    public static function provideDefaultResolverConfig(): iterable
    {
        yield 'not set' => [
            'config' => [],
            'expectedRegistered' => true,
        ];

        yield 'use_default_resolver true' => [
            'config' => ['easy-pagination.use_default_resolver' => true],
            'expectedRegistered' => true,
        ];

        yield 'use_default_resolver false' => [
            'config' => ['easy-pagination.use_default_resolver' => false],
            'expectedRegistered' => false,
        ];

        yield 'misspelled user_default_resolver false is ignored' => [
            'config' => ['easy-pagination.user_default_resolver' => false],
            'expectedRegistered' => true,
        ];
    }

    public function testItHasDefaultConfig(): void
    {
        $app = $this->getApplication();

        $config = $app->make(PaginationProviderInterface::class)
            ->getPaginationConfigProvider();

        self::assertSame('page', $config->getPageAttribute());
        self::assertSame(1, $config->getPageDefault());
        self::assertSame('perPage', $config->getPerPageAttribute());
        self::assertSame(15, $config->getPerPageDefault());
        self::assertNull($config->getPerPageMax());
    }

    #[WithEnvironmentVariable('PAGINATION_PER_PAGE_MAX', '')]
    public function testItHasNoPerPageMaxWhenEnvironmentVariableIsEmpty(): void
    {
        $app = $this->getApplication();

        $config = $app->make(PaginationProviderInterface::class)
            ->getPaginationConfigProvider();

        self::assertNull($config->getPerPageMax());
    }

    public function testItPassesPerPageMaxFromConfig(): void
    {
        $app = $this->getApplication();
        $app->make('config')
            ->set('easy-pagination.pagination', [
                'page_attribute' => 'page',
                'page_default' => 1,
                'per_page_attribute' => 'perPage',
                'per_page_default' => 15,
                'per_page_max' => '50',
            ]);
        $paginationProvider = $app->make(PaginationProviderInterface::class);
        $paginationProvider->setResolver(new FromHttpFoundationRequestPaginationResolver(
            $paginationProvider->getPaginationConfigProvider(),
            new Request(['perPage' => 500])
        ));

        $pagination = $paginationProvider->getPagination();

        self::assertSame(50, $paginationProvider->getPaginationConfigProvider()->getPerPageMax());
        self::assertSame(50, $pagination->getPerPage());
    }

    public function testItPublishesTheConfigFile(): void
    {
        $app = $this->getApplication();

        $app->boot();

        self::assertSame(
            [
                \dirname(__DIR__, 3) . '/laravel/config/easy-pagination.php' => $app->basePath(
                    'config/easy-pagination.php'
                ),
            ],
            ServiceProvider::pathsToPublish(EasyPaginationServiceProvider::class)
        );
    }

    #[WithEnvironmentVariable('PAGINATION_PAGE_ATTRIBUTE', 'some-page')]
    #[WithEnvironmentVariable('PAGINATION_PAGE_DEFAULT', '3')]
    #[WithEnvironmentVariable('PAGINATION_PER_PAGE_ATTRIBUTE', 'some-per-page')]
    #[WithEnvironmentVariable('PAGINATION_PER_PAGE_DEFAULT', '25')]
    #[WithEnvironmentVariable('PAGINATION_PER_PAGE_MAX', '70')]
    #[WithEnvironmentVariable('PAGINATION_USE_DEFAULT_RESOLVER', 'false')]
    public function testItReadsConfigFromEnvironmentVariables(): void
    {
        $app = $this->getApplication();

        $config = $app->make(PaginationProviderInterface::class)
            ->getPaginationConfigProvider();

        self::assertSame('some-page', $config->getPageAttribute());
        self::assertSame(3, $config->getPageDefault());
        self::assertSame('some-per-page', $config->getPerPageAttribute());
        self::assertSame(25, $config->getPerPageDefault());
        self::assertSame(70, $config->getPerPageMax());
        self::assertFalse($app->bound(PaginationFromRequestListener::class));
    }

    #[DataProvider('provideDefaultResolverConfig')]
    public function testItRegistersDefaultResolver(array $config, bool $expectedRegistered): void
    {
        $app = $this->getApplication(config: $config);

        self::assertSame($expectedRegistered, $app->bound(PaginationFromRequestListener::class));
    }

    public function testSanity(): void
    {
        $app = $this->getApplication();

        $paginationProvider = $app->make(PaginationProviderInterface::class);
        $paginationProvider
            ->setResolver(new DefaultPaginationResolver($paginationProvider->getPaginationConfigProvider()));

        self::assertInstanceOf(PaginationProviderInterface::class, $paginationProvider);
    }
}
