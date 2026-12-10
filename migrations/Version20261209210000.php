<?php

declare(strict_types = 1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Remove legacy (DC2Type:json_array) column comments left over from DBAL 2.
 */
final class Version20261209210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove legacy DC2Type:json_array column comments from mwl.cards and user.introductions';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform,
            'Migration can only be executed safely on MySQL/MariaDB.'
        );

        $this->addSql("ALTER TABLE mwl CHANGE cards cards JSON NOT NULL COMMENT ''");
        $this->addSql("ALTER TABLE user CHANGE introductions introductions JSON DEFAULT NULL COMMENT ''");
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform,
            'Migration can only be executed safely on MySQL/MariaDB.'
        );

        $this->addSql("ALTER TABLE mwl CHANGE cards cards JSON NOT NULL COMMENT '(DC2Type:json_array)'");
        $this->addSql("ALTER TABLE user CHANGE introductions introductions JSON DEFAULT NULL COMMENT '(DC2Type:json_array)'");
    }
}
