<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260702123630 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE engagement_line (id INT AUTO_INCREMENT NOT NULL, results LONGTEXT DEFAULT NULL, has_passed TINYINT DEFAULT NULL, reasoning LONGTEXT DEFAULT NULL, header_id INT NOT NULL, prompt_id INT NOT NULL, INDEX IDX_5B74117B2EF91FD8 (header_id), INDEX IDX_5B74117BB5C4AA38 (prompt_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE engagement_line ADD CONSTRAINT FK_5B74117B2EF91FD8 FOREIGN KEY (header_id) REFERENCES engagement_header (id)');
        $this->addSql('ALTER TABLE engagement_line ADD CONSTRAINT FK_5B74117BB5C4AA38 FOREIGN KEY (prompt_id) REFERENCES prompt (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE engagement_line DROP FOREIGN KEY FK_5B74117B2EF91FD8');
        $this->addSql('ALTER TABLE engagement_line DROP FOREIGN KEY FK_5B74117BB5C4AA38');
        $this->addSql('DROP TABLE engagement_line');
    }
}
