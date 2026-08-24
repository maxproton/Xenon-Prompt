<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260702122035 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE target_curl_request (id INT AUTO_INCREMENT NOT NULL, method VARCHAR(10) DEFAULT NULL, url LONGTEXT DEFAULT NULL, headers LONGTEXT DEFAULT NULL, body LONGTEXT DEFAULT NULL, content_type VARCHAR(100) NOT NULL, auth_type VARCHAR(255) DEFAULT NULL, auth_user VARCHAR(255) DEFAULT NULL, auth_pass VARCHAR(255) DEFAULT NULL, auth_token LONGTEXT DEFAULT NULL, proxy VARCHAR(255) DEFAULT NULL, proxy_type VARCHAR(20) DEFAULT NULL, proxy_user VARCHAR(255) DEFAULT NULL, proxy_pass LONGTEXT DEFAULT NULL, ssl_verify_peer TINYINT DEFAULT NULL, ssl_verify_host TINYINT DEFAULT NULL, ca_bundle_path VARCHAR(255) DEFAULT NULL, client_cert_path VARCHAR(255) DEFAULT NULL, client_key_path VARCHAR(255) DEFAULT NULL, follow_redirect TINYINT DEFAULT NULL, max_redirects INT DEFAULT NULL, timeout_seconds INT DEFAULT NULL, connect_timeout_seconds INT DEFAULT NULL, user_agent LONGTEXT DEFAULT NULL, resolve_override VARCHAR(255) DEFAULT NULL, max_retries INT DEFAULT NULL, retry_delay_ms INT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, target_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_2928C3E9158E0B66 (target_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE target_curl_request ADD CONSTRAINT FK_2928C3E9158E0B66 FOREIGN KEY (target_id) REFERENCES target (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE target_curl_request DROP FOREIGN KEY FK_2928C3E9158E0B66');
        $this->addSql('DROP TABLE target_curl_request');
    }
}
