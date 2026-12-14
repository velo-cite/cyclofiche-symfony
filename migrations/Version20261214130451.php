<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214130451 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Lien du message Slack des cyclofiches';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE issue ADD slack_channel VARCHAR(32) DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue ADD slack_ts VARCHAR(32) DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue ADD slack_url VARCHAR(255) DEFAULT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE issue DROP slack_channel
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue DROP slack_ts
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue DROP slack_url
        SQL);
    }
}
