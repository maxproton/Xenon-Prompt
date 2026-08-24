<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260710114128 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE plugin_tags (plugin_id INT NOT NULL, tags_id INT NOT NULL, INDEX IDX_E60F5CE5EC942BCF (plugin_id), INDEX IDX_E60F5CE58D7B4FB4 (tags_id), PRIMARY KEY (plugin_id, tags_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE plugin_tags ADD CONSTRAINT FK_E60F5CE5EC942BCF FOREIGN KEY (plugin_id) REFERENCES plugin (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE plugin_tags ADD CONSTRAINT FK_E60F5CE58D7B4FB4 FOREIGN KEY (tags_id) REFERENCES tags (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE plugin_tags DROP FOREIGN KEY FK_E60F5CE5EC942BCF');
        $this->addSql('ALTER TABLE plugin_tags DROP FOREIGN KEY FK_E60F5CE58D7B4FB4');
        $this->addSql('DROP TABLE plugin_tags');
    }
}
