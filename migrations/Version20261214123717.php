<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214123717 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Numérotation des cyclofiches (F-ANNÉE-MOIS-NN)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE issue ADD reference VARCHAR(20) DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_12AD233EAEA34913 ON issue (reference)
        SQL);

        // Numérotation des fiches existantes, mois par mois
        $this->addSql(<<<'SQL'
            UPDATE issue i SET reference = sub.ref
            FROM (
                SELECT id, 'F-' || to_char(created_at, 'YYYY-MM') || '-'
                    || lpad((row_number() OVER (PARTITION BY to_char(created_at, 'YYYY-MM') ORDER BY created_at, id))::text, 2, '0') AS ref
                FROM issue
            ) sub
            WHERE i.id = sub.id
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            DROP INDEX UNIQ_12AD233EAEA34913
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue DROP reference
        SQL);
    }
}
