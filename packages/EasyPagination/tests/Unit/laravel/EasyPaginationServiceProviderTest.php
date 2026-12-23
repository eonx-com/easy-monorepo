<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Laravel;

use EonX\EasyPagination\Laravel\Listeners\PaginationFromRequestListener;
use EonX\EasyPagination\Provider\PaginationProviderInterface;
use EonX\EasyPagination\Resolver\DefaultPaginationResolver;
use EonX\EasyPagination\Resolver\FromHttpFoundationRequestPaginationResolver;
use PHPUnit\Framework\Attributes\DataProvider;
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

        yield 'use_default_resolver string 1' => [
            'config' => ['easy-pagination.use_default_resolver' => '1'],
            'expectedRegistered' => true,
        ];

        yield 'use_default_resolver string 0' => [
            'config' => ['easy-pagination.use_default_resolver' => '0'],
            'expectedRegistered' => false,
        ];

        yield 'use_default_resolver string off' => [
            'config' => ['easy-pagination.use_default_resolver' => 'off'],
            'expectedRegistered' => false,
        ];

        yield 'use_default_resolver empty string' => [
            'config' => ['easy-pagination.use_default_resolver' => ''],
            'expectedRegistered' => false,
        ];

        yield 'use_default_resolver null' => [
            'config' => ['easy-pagination.use_default_resolver' => null],
            'expectedRegistered' => true,
        ];

        yield 'use_default_resolver unknown string is ignored' => [
            'config' => ['easy-pagination.use_default_resolver' => 'enabled'],
            'expectedRegistered' => true,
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
