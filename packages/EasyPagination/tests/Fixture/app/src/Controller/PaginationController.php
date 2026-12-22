<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Fixture\App\Controller;

use EonX\EasyPagination\Pagination\StatelessPagination;
use Symfony\Component\HttpFoundation\JsonResponse;

final readonly class PaginationController
{
    public function __construct(
        private StatelessPagination $pagination,
    ) {}

    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'nextPageUrl' => $this->pagination->getUrl($this->pagination->getPage() + 1),
            'page' => $this->pagination->getPage(),
            'pageAttribute' => $this->pagination->getPageAttribute(),
            'perPage' => $this->pagination->getPerPage(),
            'perPageAttribute' => $this->pagination->getPerPageAttribute(),
        ]);
    }
}
