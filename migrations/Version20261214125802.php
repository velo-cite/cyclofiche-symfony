<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214125802 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Soutiens (votes) des cyclofiches';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE issue_vote (id SERIAL NOT NULL, issue_id INT NOT NULL, user_id INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_2F74DA85E7AA58C ON issue_vote (issue_id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_2F74DA8A76ED395 ON issue_vote (user_id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_ISSUE_VOTE_ISSUE_USER ON issue_vote (issue_id, user_id)
        SQL);
        $this->addSql(<<<'SQL'
            COMMENT ON COLUMN issue_vote.created_at IS '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue_vote ADD CONSTRAINT FK_2F74DA85E7AA58C FOREIGN KEY (issue_id) REFERENCES issue (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue_vote ADD CONSTRAINT FK_2F74DA8A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE issue_vote DROP CONSTRAINT FK_2F74DA85E7AA58C
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue_vote DROP CONSTRAINT FK_2F74DA8A76ED395
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE issue_vote
        SQL);
    }
}
