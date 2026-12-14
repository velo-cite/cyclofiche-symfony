<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214130122 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Catégories en carte de chaleur (stationnement gênant)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE issue_category ADD heatmap BOOLEAN DEFAULT false NOT NULL
        SQL);
        $this->addSql("UPDATE issue_category SET heatmap = true WHERE libelle = 'Stationnement sauvage'");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE issue_category DROP heatmap
        SQL);
    }
}
