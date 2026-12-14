<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214125555 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Observations de terrain';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE field_report (id SERIAL NOT NULL, issue_id INT NOT NULL, user_id INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, comment TEXT DEFAULT NULL, PRIMARY KEY(id))
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_EE6BFB865E7AA58C ON field_report (issue_id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_EE6BFB86A76ED395 ON field_report (user_id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_FIELD_REPORT_ISSUE_USER ON field_report (issue_id, user_id)
        SQL);
        $this->addSql(<<<'SQL'
            COMMENT ON COLUMN field_report.created_at IS '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE field_report ADD CONSTRAINT FK_EE6BFB865E7AA58C FOREIGN KEY (issue_id) REFERENCES issue (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE field_report ADD CONSTRAINT FK_EE6BFB86A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE field_report DROP CONSTRAINT FK_EE6BFB865E7AA58C
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE field_report DROP CONSTRAINT FK_EE6BFB86A76ED395
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE field_report
        SQL);
    }
}
