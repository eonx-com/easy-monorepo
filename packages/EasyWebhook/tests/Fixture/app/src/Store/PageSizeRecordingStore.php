<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Fixture\App\Store;

use DateTimeInterface;
use EonX\EasyPagination\Pagination\PaginationInterface;
use EonX\EasyPagination\Paginator\LengthAwarePaginatorInterface;
use EonX\EasyWebhook\Common\Entity\WebhookInterface;
use EonX\EasyWebhook\Common\Store\SendAfterStoreInterface;
use EonX\EasyWebhook\Common\Store\StoreInterface;
use EonX\EasyWebhook\Doctrine\Store\DoctrineDbalStore;

final class PageSizeRecordingStore implements StoreInterface, SendAfterStoreInterface
{
    /**
     * @var int[]
     */
    private array $pageSizes = [];

    public function __construct(
        private readonly DoctrineDbalStore $decorated,
    ) {}

    public function find(string $id): ?WebhookInterface
    {
        return $this->decorated->find($id);
    }

    public function findDueWebhooks(
        PaginationInterface $pagination,
        ?DateTimeInterface $sendAfter = null,
        ?string $timezone = null,
    ): LengthAwarePaginatorInterface {
        $this->pageSizes[] = $pagination->getPerPage();

        return $this->decorated->findDueWebhooks($pagination, $sendAfter, $timezone);
    }

    public function generateWebhookId(): string
    {
        return $this->decorated->generateWebhookId();
    }

    /**
     * @return int[]
     */
    public function getPageSizes(): array
    {
        return \array_values(\array_unique($this->pageSizes));
    }

    public function store(WebhookInterface $webhook): WebhookInterface
    {
        return $this->decorated->store($webhook);
    }
}
