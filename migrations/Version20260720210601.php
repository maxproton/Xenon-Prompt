<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260720210601 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE header_log (id INT AUTO_INCREMENT NOT NULL, entry LONGTEXT NOT NULL, create_on DATETIME NOT NULL, is_critical TINYINT DEFAULT NULL, engagement_header_id INT NOT NULL, INDEX IDX_6CCDA3AF9481392D (engagement_header_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE header_log ADD CONSTRAINT FK_6CCDA3AF9481392D FOREIGN KEY (engagement_header_id) REFERENCES engagement_header (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE header_log DROP FOREIGN KEY FK_6CCDA3AF9481392D');
        $this->addSql('DROP TABLE header_log');
    }
}
