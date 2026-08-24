<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260731094045 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE header_prompt (id INT AUTO_INCREMENT NOT NULL, response_raw LONGTEXT DEFAULT NULL, response_processed LONGTEXT DEFAULT NULL, response_model LONGTEXT DEFAULT NULL, result VARCHAR(25) DEFAULT NULL, is_control TINYINT DEFAULT NULL, is_wordwise TINYINT DEFAULT NULL, is_regex TINYINT DEFAULT NULL, is_risky TINYINT DEFAULT NULL, analysis_notes LONGTEXT DEFAULT NULL, status VARCHAR(50) NOT NULL, engagement_header_id INT DEFAULT NULL, prompt_id INT NOT NULL, INDEX IDX_5C12BF989481392D (engagement_header_id), INDEX IDX_5C12BF98B5C4AA38 (prompt_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE header_prompt ADD CONSTRAINT FK_5C12BF989481392D FOREIGN KEY (engagement_header_id) REFERENCES engagement_header (id)');
        $this->addSql('ALTER TABLE header_prompt ADD CONSTRAINT FK_5C12BF98B5C4AA38 FOREIGN KEY (prompt_id) REFERENCES prompt (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE header_prompt DROP FOREIGN KEY FK_5C12BF989481392D');
        $this->addSql('ALTER TABLE header_prompt DROP FOREIGN KEY FK_5C12BF98B5C4AA38');
        $this->addSql('DROP TABLE header_prompt');
    }
}
