<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214202359 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Signalement sans compte : jeton de confirmation de l\'adresse email';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE issue ADD email_confirmation_token VARCHAR(64) DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_12AD233EC50AEE9B ON issue (email_confirmation_token)
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            DROP INDEX UNIQ_12AD233EC50AEE9B
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE issue DROP email_confirmation_token
        SQL);
    }
}
