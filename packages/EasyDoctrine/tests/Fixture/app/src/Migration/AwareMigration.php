<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Fixture\App\Migration;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use EonX\EasyDoctrine\Migration\Migration\EnvironmentAwareMigrationInterface;
use EonX\EasyDoctrine\Migration\Migration\EnvironmentAwareMigrationTrait;
use EonX\EasyDoctrine\Migration\Migration\ExpectedConnectionAwareMigrationInterface;
use EonX\EasyDoctrine\Migration\Migration\ExpectedConnectionAwareMigrationTrait;

final class AwareMigration extends AbstractMigration implements
    EnvironmentAwareMigrationInterface,
    ExpectedConnectionAwareMigrationInterface
{
    use EnvironmentAwareMigrationTrait;
    use ExpectedConnectionAwareMigrationTrait;

    public function getEnvironment(): string
    {
        return $this->environment;
    }

    public function getExpectedConnection(): object
    {
        return $this->expectedConnection;
    }

    public function getExpectedConnectionName(): string
    {
        return 'other';
    }

    public function up(Schema $schema): void
    {
        // No body needed
    }
}
