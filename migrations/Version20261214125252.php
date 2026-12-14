<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214125252 extends AbstractMigration
{
    public function getDescription(): string
    {
        return "Message d'aide des catégories";
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE issue_category ADD hint TEXT DEFAULT NULL
        SQL);
        $this->addSql("UPDATE issue_category SET hint = 'Merci de penser à prendre en photo l''arrêté affiché sur la barrière.' WHERE libelle = 'Chantiers'");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE issue_category DROP hint
        SQL);
    }
}
