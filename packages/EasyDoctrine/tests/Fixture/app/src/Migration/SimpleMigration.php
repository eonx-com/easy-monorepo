<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Fixture\App\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class SimpleMigration extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // No body needed
    }
}
