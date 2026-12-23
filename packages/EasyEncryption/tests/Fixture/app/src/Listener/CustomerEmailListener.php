<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Fixture\App\Listener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use EonX\EasyEncryption\Tests\Fixture\App\Entity\Customer;

#[AsDoctrineListener(Events::postFlush)]
final class CustomerEmailListener
{
    /**
     * @var array<string|null>
     */
    private array $emails = [];

    /**
     * @return array<string|null>
     */
    public function getEmails(): array
    {
        return $this->emails;
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        $customer = $args->getObjectManager()
            ->find(Customer::class, 'some-id');

        $this->emails[] = $customer?->getEmail();
    }
}
