<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214015702 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the leads table for website contact requests';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE leads (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, intent VARCHAR(20) NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, company VARCHAR(160) DEFAULT NULL, size VARCHAR(40) DEFAULT NULL, area VARCHAR(80) DEFAULT NULL, message LONGTEXT DEFAULT NULL, source VARCHAR(40) DEFAULT NULL, status VARCHAR(20) NOT NULL, notes LONGTEXT DEFAULT NULL, ip VARCHAR(45) DEFAULT NULL, INDEX idx_lead_status (status), INDEX idx_lead_created (created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE leads');
    }
}
