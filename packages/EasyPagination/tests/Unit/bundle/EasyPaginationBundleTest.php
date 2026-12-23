<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Bundle;

use EonX\EasyPagination\Exception\InvalidPageDefaultException;
use EonX\EasyPagination\Exception\InvalidPerPageDefaultException;
use EonX\EasyPagination\Exception\InvalidPerPageMaxException;
use EonX\EasyPagination\Provider\PaginationConfigProviderInterface;
use EonX\EasyPagination\Provider\PaginationProviderInterface;
use EonX\EasyPagination\Resolver\DefaultPaginationResolver;
use EonX\EasyPagination\Resolver\FromHttpFoundationRequestPaginationResolver;
use EonX\EasyPagination\Tests\Stub\Kernel\KernelStub;
use EonX\EasyPagination\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;

final class EasyPaginationBundleTest extends AbstractUnitTestCase
{
    /**
     * @see testPaginationResolver
     */
    public static function providePaginationResolverData(): iterable
    {
        yield 'Page_PerPage_Defaults' => [
            __DIR__ . '/../../Fixture/config/page_perPage_1_15.php',
            self::createRequest(),
            1,
            15,
        ];

        yield 'Page_PerPage_2_30' => [
            __DIR__ . '/../../Fixture/config/page_perPage_1_15.php',
            self::createRequest([
                'page' => 2,
                'perPage' => 30,
            ]),
            2,
            30,
        ];

        yield 'Page_PerPage_Max_50' => [
            __DIR__ . '/../../Fixture/config/page_perPage_1_15_max_50.php',
            self::createRequest([
                'page' => 2,
                'perPage' => 500,
            ]),
            2,
            50,
        ];
    }

    /**
     * @see testItThrowsOnValuesBelowOne
     */
    public static function provideValuesBelowOne(): iterable
    {
        yield 'page_default 0' => [
            'config' => __DIR__ . '/../../Fixture/config/page_perPage_0_15.php',
            'exception' => InvalidPageDefaultException::class,
            'message' => 'The default page must be at least 1, 0 given.',
        ];

        yield 'per_page_default 0' => [
            'config' => __DIR__ . '/../../Fixture/config/page_perPage_1_0.php',
            'exception' => InvalidPerPageDefaultException::class,
            'message' => 'The default page size must be at least 1, 0 given.',
        ];

        yield 'per_page_default 0 from env' => [
            'config' => __DIR__ . '/../../Fixture/config/page_perPage_1_env_0.php',
            'exception' => InvalidPerPageDefaultException::class,
            'message' => 'The default page size must be at least 1, 0 given.',
        ];

        yield 'per_page_max 0' => [
            'config' => __DIR__ . '/../../Fixture/config/page_perPage_1_15_max_0.php',
            'exception' => InvalidPerPageMaxException::class,
            'message' => 'The maximum page size must be at least 1 or null, 0 given.',
        ];
    }

    public function testItHasDefaultConfig(): void
    {
        $kernel = new KernelStub();
        $kernel->boot();

        $config = $kernel->getContainer()
            ->get(PaginationConfigProviderInterface::class);

        self::assertSame('page', $config->getPageAttribute());
        self::assertSame(1, $config->getPageDefault());
        self::assertSame('perPage', $config->getPerPageAttribute());
        self::assertSame(15, $config->getPerPageDefault());
        self::assertNull($config->getPerPageMax());
    }

    public function testItResolvesPerPageDefaultFromEnv(): void
    {
        $kernel = new KernelStub(__DIR__ . '/../../Fixture/config/page_perPage_1_env_30.php');
        $kernel->boot();

        $config = $kernel->getContainer()
            ->get(PaginationConfigProviderInterface::class);

        self::assertSame(30, $config->getPerPageDefault());
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('provideValuesBelowOne')]
    public function testItThrowsOnValuesBelowOne(string $config, string $exception, string $message): void
    {
        $kernel = new KernelStub($config);
        $kernel->boot();

        $this->expectException($exception);
        $this->expectExceptionMessage($message);

        $kernel->getContainer()
            ->get(PaginationConfigProviderInterface::class);
    }

    #[DataProvider('providePaginationResolverData')]
    public function testPaginationResolver(string $config, Request $request, int $page, int $perPage): void
    {
        $kernel = new KernelStub($config);
        KernelStub::setRequest($request);
        $kernel->boot();
        $container = $kernel->getContainer();
        /** @var \EonX\EasyPagination\Provider\PaginationProviderInterface $paginationProvider */
        $paginationProvider = $container->get(PaginationProviderInterface::class);
        $paginationProvider->setResolver(new FromHttpFoundationRequestPaginationResolver(
            $container->get(PaginationConfigProviderInterface::class),
            $request
        ));

        $pagination = $paginationProvider->getPagination();

        self::assertSame($page, $pagination->getPage());
        self::assertSame($perPage, $pagination->getPerPage());
        self::assertSame('page', $pagination->getPageAttribute());
        self::assertSame('perPage', $pagination->getPerPageAttribute());
        self::assertSame(
            "http://eonx.com?page={$page}&perPage={$perPage}",
            $pagination->getUrl($pagination->getPage())
        );
    }

    public function testSanity(): void
    {
        $kernel = new KernelStub();
        $kernel->boot();
        $container = $kernel->getContainer();

        $paginationProvider = $container->get(PaginationProviderInterface::class);
        $paginationProvider->setResolver(
            new DefaultPaginationResolver($paginationProvider->getPaginationConfigProvider())
        );

        self::assertInstanceOf(PaginationProviderInterface::class, $paginationProvider);
    }

    private static function createRequest(?array $query = null): Request
    {
        return new Request($query ?? [], [], [], [], [], [
            'HTTP_HOST' => 'eonx.com',
        ]);
    }
}
