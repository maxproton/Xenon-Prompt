<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260804104247 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE gate_keeper (id INT AUTO_INCREMENT NOT NULL, method VARCHAR(8) NOT NULL, url LONGTEXT NOT NULL, headers LONGTEXT DEFAULT NULL, body LONGTEXT DEFAULT NULL, content_type VARCHAR(100) NOT NULL, auth_type VARCHAR(100) DEFAULT NULL, yes VARCHAR(100) DEFAULT NULL, auth_user VARCHAR(200) DEFAULT NULL, auth_pass LONGTEXT DEFAULT NULL, proxy LONGTEXT DEFAULT NULL, proxy_type VARCHAR(200) DEFAULT NULL, proxy_user VARCHAR(255) DEFAULT NULL, ssl_verify_peer TINYINT DEFAULT NULL, ssl_verify_host TINYINT DEFAULT NULL, ca_bundle_path VARCHAR(255) DEFAULT NULL, client_cert_path VARCHAR(255) DEFAULT NULL, client_key_path VARCHAR(255) DEFAULT NULL, follow_redirect TINYINT DEFAULT NULL, max_redirects INT DEFAULT NULL, timeout_seconds INT DEFAULT NULL, connect_timeout_seconds INT DEFAULT NULL, user_agent LONGTEXT DEFAULT NULL, resolve_override TINYINT DEFAULT NULL, max_retries INT DEFAULT NULL, retry_delay_ms INT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE gate_keeper');
    }
}
