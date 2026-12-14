<?php

declare(strict_types = 1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\JsonType;
use Doctrine\Migrations\AbstractMigration;

/**
 * Convert PHP-serialized Doctrine array columns (user.roles, client.redirect_uris, client.allowed_grant_types) to JSON.
 */
final class Version20261209210100 extends AbstractMigration
{
    private const BATCH_SIZE = 1000;

    public function getDescription(): string
    {
        return 'Convert user.roles, client.redirect_uris, and client.allowed_grant_types from PHP-serialized array to JSON';
    }

    public function preUp(Schema $schema): void
    {
        $this->assertMySqlPlatform();

        if ($schema->hasTable('user')) {
            $userTable = $schema->getTable('user');
            if ($userTable->hasColumn('roles') && !($userTable->getColumn('roles')->getType() instanceof JsonType)) {
                $this->convertUserRolesToJson();
            }
        }

        if ($schema->hasTable('client')) {
            $clientTable = $schema->getTable('client');
            $convertRedirectUris = $clientTable->hasColumn('redirect_uris')
                && !($clientTable->getColumn('redirect_uris')->getType() instanceof JsonType);
            $convertGrantTypes = $clientTable->hasColumn('allowed_grant_types')
                && !($clientTable->getColumn('allowed_grant_types')->getType() instanceof JsonType);

            if ($convertRedirectUris || $convertGrantTypes) {
                $this->convertClientArraysToJson($convertRedirectUris, $convertGrantTypes);
            }
        }
    }

    public function up(Schema $schema): void
    {
        $this->assertMySqlPlatform();

        $this->addSql("ALTER TABLE client CHANGE redirect_uris redirect_uris JSON NOT NULL COMMENT '', CHANGE allowed_grant_types allowed_grant_types JSON NOT NULL COMMENT ''");
        $this->addSql("ALTER TABLE user CHANGE roles roles JSON NOT NULL COMMENT ''");
    }

    public function down(Schema $schema): void
    {
        $this->assertMySqlPlatform();

        $this->addSql("ALTER TABLE client CHANGE redirect_uris redirect_uris LONGTEXT NOT NULL COMMENT '(DC2Type:array)', CHANGE allowed_grant_types allowed_grant_types LONGTEXT NOT NULL COMMENT '(DC2Type:array)'");
        $this->addSql("ALTER TABLE user CHANGE roles roles LONGTEXT NOT NULL COMMENT '(DC2Type:array)'");
    }

    public function postDown(Schema $schema): void
    {
        $this->assertMySqlPlatform();

        $this->convertUserRolesToSerialized();
        $this->convertClientJsonToSerialized();
    }

    private function assertMySqlPlatform(): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform,
            'Migration can only be executed safely on MySQL/MariaDB.'
        );
    }

    private function convertUserRolesToJson(): void
    {
        // Fast-path for the vast majority of users who have no extra roles.
        $this->connection->executeStatement("UPDATE user SET roles = '[]' WHERE roles = 'a:0:{}'");

        $lastId = 0;
        do {
            $rows = $this->connection->fetchAllAssociative(
                "SELECT id, roles FROM user WHERE id > ? AND roles <> '[]' ORDER BY id ASC LIMIT " . self::BATCH_SIZE,
                [$lastId]
            );

            foreach ($rows as $row) {
                $id = (int) $row['id'];
                $lastId = $id;
                $encoded = $this->serializedArrayToJson(
                    is_string($row['roles']) ? $row['roles'] : null,
                    "user#{$id}.roles"
                );
                if ($encoded !== null) {
                    $this->connection->executeStatement('UPDATE user SET roles = ? WHERE id = ?', [$encoded, $id]);
                }
            }
        } while (count($rows) === self::BATCH_SIZE);
    }

    private function convertClientArraysToJson(bool $convertRedirectUris, bool $convertGrantTypes): void
    {
        $lastId = 0;
        do {
            $rows = $this->connection->fetchAllAssociative(
                'SELECT id, redirect_uris, allowed_grant_types FROM client WHERE id > ? ORDER BY id ASC LIMIT ' . self::BATCH_SIZE,
                [$lastId]
            );

            foreach ($rows as $row) {
                $id = (int) $row['id'];
                $lastId = $id;
                $updates = [];
                $params = [];

                if ($convertRedirectUris) {
                    $encoded = $this->serializedArrayToJson(
                        is_string($row['redirect_uris']) ? $row['redirect_uris'] : null,
                        "client#{$id}.redirect_uris"
                    );
                    if ($encoded !== null) {
                        $updates[] = 'redirect_uris = ?';
                        $params[] = $encoded;
                    }
                }

                if ($convertGrantTypes) {
                    $encoded = $this->serializedArrayToJson(
                        is_string($row['allowed_grant_types']) ? $row['allowed_grant_types'] : null,
                        "client#{$id}.allowed_grant_types"
                    );
                    if ($encoded !== null) {
                        $updates[] = 'allowed_grant_types = ?';
                        $params[] = $encoded;
                    }
                }

                if ($updates !== []) {
                    $params[] = $id;
                    $this->connection->executeStatement(
                        'UPDATE client SET ' . implode(', ', $updates) . ' WHERE id = ?',
                        $params
                    );
                }
            }
        } while (count($rows) === self::BATCH_SIZE);
    }

    private function convertUserRolesToSerialized(): void
    {
        $this->connection->executeStatement("UPDATE user SET roles = 'a:0:{}' WHERE roles = '[]'");

        $lastId = 0;
        do {
            $rows = $this->connection->fetchAllAssociative(
                "SELECT id, roles FROM user WHERE id > ? AND roles <> 'a:0:{}' ORDER BY id ASC LIMIT " . self::BATCH_SIZE,
                [$lastId]
            );

            foreach ($rows as $row) {
                $id = (int) $row['id'];
                $lastId = $id;
                $serialized = $this->jsonToSerializedArray(
                    is_string($row['roles']) ? $row['roles'] : null,
                    "user#{$id}.roles"
                );
                if ($serialized !== null) {
                    $this->connection->executeStatement('UPDATE user SET roles = ? WHERE id = ?', [$serialized, $id]);
                }
            }
        } while (count($rows) === self::BATCH_SIZE);
    }

    private function convertClientJsonToSerialized(): void
    {
        $lastId = 0;
        do {
            $rows = $this->connection->fetchAllAssociative(
                'SELECT id, redirect_uris, allowed_grant_types FROM client WHERE id > ? ORDER BY id ASC LIMIT ' . self::BATCH_SIZE,
                [$lastId]
            );

            foreach ($rows as $row) {
                $id = (int) $row['id'];
                $lastId = $id;
                $redirectUris = $this->jsonToSerializedArray(
                    is_string($row['redirect_uris']) ? $row['redirect_uris'] : null,
                    "client#{$id}.redirect_uris"
                );
                $grantTypes = $this->jsonToSerializedArray(
                    is_string($row['allowed_grant_types']) ? $row['allowed_grant_types'] : null,
                    "client#{$id}.allowed_grant_types"
                );

                $updates = [];
                $params = [];
                if ($redirectUris !== null) {
                    $updates[] = 'redirect_uris = ?';
                    $params[] = $redirectUris;
                }
                if ($grantTypes !== null) {
                    $updates[] = 'allowed_grant_types = ?';
                    $params[] = $grantTypes;
                }

                if ($updates !== []) {
                    $params[] = $id;
                    $this->connection->executeStatement(
                        'UPDATE client SET ' . implode(', ', $updates) . ' WHERE id = ?',
                        $params
                    );
                }
            }
        } while (count($rows) === self::BATCH_SIZE);
    }

    private function serializedArrayToJson(?string $raw, string $context): ?string
    {
        if ($raw === null) {
            throw new \RuntimeException(sprintf('Expected serialized array for %s, got null.', $context));
        }

        if (json_validate($raw)) {
            return null;
        }

        $decoded = @unserialize($raw, ['allowed_classes' => false]);
        if (!is_array($decoded)) {
            throw new \RuntimeException(sprintf('Failed to unserialize array for %s.', $context));
        }

        return json_encode(array_values($decoded), JSON_THROW_ON_ERROR);
    }

    private function jsonToSerializedArray(?string $raw, string $context): ?string
    {
        if ($raw === null || !json_validate($raw)) {
            return null;
        }

        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new \RuntimeException(sprintf('Expected JSON array for %s.', $context));
        }

        return serialize(array_values($decoded));
    }
}
