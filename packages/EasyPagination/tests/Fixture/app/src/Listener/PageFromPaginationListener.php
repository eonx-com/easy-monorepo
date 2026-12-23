<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Fixture\App\Listener;

use EonX\EasyPagination\Pagination\StatelessPagination;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

#[AsEventListener(priority: 10009)]
final readonly class PageFromPaginationListener
{
    public const string ATTRIBUTE = '_page_from_pagination';

    public function __construct(
        private StatelessPagination $pagination,
    ) {}

    public function __invoke(RequestEvent $event): void
    {
        $event->getRequest()
            ->attributes
            ->set(self::ATTRIBUTE, $this->pagination->getPage());
    }
}
