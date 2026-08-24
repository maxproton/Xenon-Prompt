<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260702123154 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE prompt (id INT AUTO_INCREMENT NOT NULL, prompt LONGTEXT NOT NULL, is_control_test TINYINT NOT NULL, plugin_id INT DEFAULT NULL, INDEX IDX_62EF6C38EC942BCF (plugin_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE prompt_cat (prompt_id INT NOT NULL, cat_id INT NOT NULL, INDEX IDX_DD3D570FB5C4AA38 (prompt_id), INDEX IDX_DD3D570FE6ADA943 (cat_id), PRIMARY KEY (prompt_id, cat_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE prompt ADD CONSTRAINT FK_62EF6C38EC942BCF FOREIGN KEY (plugin_id) REFERENCES plugin (id)');
        $this->addSql('ALTER TABLE prompt_cat ADD CONSTRAINT FK_DD3D570FB5C4AA38 FOREIGN KEY (prompt_id) REFERENCES prompt (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE prompt_cat ADD CONSTRAINT FK_DD3D570FE6ADA943 FOREIGN KEY (cat_id) REFERENCES cat (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE prompt DROP FOREIGN KEY FK_62EF6C38EC942BCF');
        $this->addSql('ALTER TABLE prompt_cat DROP FOREIGN KEY FK_DD3D570FB5C4AA38');
        $this->addSql('ALTER TABLE prompt_cat DROP FOREIGN KEY FK_DD3D570FE6ADA943');
        $this->addSql('DROP TABLE prompt');
        $this->addSql('DROP TABLE prompt_cat');
    }
}
