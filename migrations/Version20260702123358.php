<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260702123358 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE engagement_header (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, created_on DATETIME NOT NULL, completed_on DATETIME DEFAULT NULL, status VARCHAR(50) NOT NULL, total_prompts INT DEFAULT NULL, completed_prompts INT DEFAULT NULL, target_id INT DEFAULT NULL, INDEX IDX_46E393C0158E0B66 (target_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE engagement_header ADD CONSTRAINT FK_46E393C0158E0B66 FOREIGN KEY (target_id) REFERENCES target (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE engagement_header DROP FOREIGN KEY FK_46E393C0158E0B66');
        $this->addSql('DROP TABLE engagement_header');
    }
}
