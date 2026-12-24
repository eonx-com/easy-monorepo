<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Controller;

use EonX\EasyPagination\Pagination\PaginationInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final readonly class PaginationController
{
    public function __construct(
        private PaginationInterface $pagination,
    ) {}

    #[Route('/pagination')]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'page' => $this->pagination->getPage(),
        ]);
    }
}
