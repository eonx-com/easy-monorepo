<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Common\Listener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\ToolEvents;
use EonX\EasyDoctrine\SessionHandler\OrmSessionHandler;
use SessionHandlerInterface;
use Symfony\Bridge\Doctrine\SchemaListener\AbstractSchemaListener;

#[AsDoctrineListener(event: ToolEvents::postGenerateSchema)]
final class OrmSessionHandlerSchemaListener extends AbstractSchemaListener
{
    private readonly ?OrmSessionHandler $sessionHandler;

    public function __construct(?SessionHandlerInterface $sessionHandler = null)
    {
        $this->sessionHandler = $sessionHandler instanceof OrmSessionHandler ? $sessionHandler : null;
    }

    public function postGenerateSchema(GenerateSchemaEventArgs $event): void
    {
        if ($this->sessionHandler === null) {
            return;
        }

        $connection = $event->getEntityManager()
            ->getConnection();
        $schema = $event->getSchema();
        $isSameDatabaseChecker = $this->getIsSameDatabaseChecker($connection);
        $sessionHandler = $this->sessionHandler;
        $configuredSchema = $this->filterSchemaChanges(
            $schema,
            $connection,
            static fn(): Schema => $sessionHandler->configureSchema($schema, $isSameDatabaseChecker)
        );

        // @todo Call setSchema() unconditionally when doctrine/orm < 3.6.8 and doctrine/dbal < 4.5 support is dropped
        if ($configuredSchema !== $schema && \method_exists($event, 'setSchema')) {
            $event->setSchema($configuredSchema);
        }
    }
}
