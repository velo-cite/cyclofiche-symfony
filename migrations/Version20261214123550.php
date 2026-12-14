<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214123550 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Nouveaux statuts des cyclofiches et horodatage de leurs changements';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE issue_status_change (id SERIAL NOT NULL, issue_id INT NOT NULL, changed_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, from_state VARCHAR(50) NOT NULL, to_state VARCHAR(50) NOT NULL, comment TEXT DEFAULT NULL, author_name VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id))
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_2C77E8B05E7AA58C ON issue_status_change (issue_id)
        SQL);
        $this->addSql(<<<'SQL'
            COMMENT ON COLUMN issue_status_change.changed_at IS '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue_status_change ADD CONSTRAINT FK_2C77E8B05E7AA58C FOREIGN KEY (issue_id) REFERENCES issue (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue ADD created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NOW() NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue DROP comment_moderator
        SQL);
        $this->addSql(<<<'SQL'
            COMMENT ON COLUMN issue.created_at IS '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql('ALTER TABLE issue ALTER created_at DROP DEFAULT');

        // Nouveaux statuts (cf. README)
        $this->addSql("UPDATE issue SET state = 'pending' WHERE state = 'review_moderator'");
        $this->addSql("UPDATE issue SET state = 'transmitted' WHERE state = 'review_metropole'");
        $this->addSql("UPDATE issue SET state = 'resolved' WHERE state = 'done'");
        $this->addSql("UPDATE issue SET state = 'intervention_refused' WHERE state = 'ignored'");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE issue_status_change DROP CONSTRAINT FK_2C77E8B05E7AA58C
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE issue_status_change
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue ADD comment_moderator TEXT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue DROP created_at
        SQL);
        $this->addSql("UPDATE issue SET state = 'review_moderator' WHERE state = 'pending'");
        $this->addSql("UPDATE issue SET state = 'review_metropole' WHERE state NOT IN ('submitted', 'review_moderator', 'resolved', 'intervention_refused', 'refused')");
        $this->addSql("UPDATE issue SET state = 'done' WHERE state = 'resolved'");
        $this->addSql("UPDATE issue SET state = 'ignored' WHERE state IN ('intervention_refused', 'refused')");
    }
}
