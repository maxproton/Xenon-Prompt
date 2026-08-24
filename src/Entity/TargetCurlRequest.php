<?php

namespace App\Entity;

use App\Repository\TargetCurlRequestRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TargetCurlRequestRepository::class)]
class TargetCurlRequest
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'targetCurlRequest', cascade: ['persist', 'remove'])]
    private ?Target $target = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $method = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $url = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $headers = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $body = null;

    #[ORM\Column(length: 100)]
    private ?string $content_type = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $auth_type = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $auth_user = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $auth_pass = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $auth_token = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $proxy = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $proxy_type = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $proxy_user = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $proxy_pass = null;

    #[ORM\Column(nullable: true)]
    private ?bool $ssl_verify_peer = null;

    #[ORM\Column(nullable: true)]
    private ?bool $ssl_verify_host = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $ca_bundle_path = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $client_cert_path = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $client_key_path = null;

    #[ORM\Column(nullable: true)]
    private ?bool $follow_redirect = null;

    #[ORM\Column(nullable: true)]
    private ?int $max_redirects = null;

    #[ORM\Column(nullable: true)]
    private ?int $timeout_seconds = null;

    #[ORM\Column(nullable: true)]
    private ?int $connect_timeout_seconds = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $user_agent = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $resolve_override = null;

    #[ORM\Column(nullable: true)]
    private ?int $max_retries = null;

    #[ORM\Column(nullable: true)]
    private ?int $retry_delay_ms = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updated_at = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTarget(): ?Target
    {
        return $this->target;
    }

    public function setTarget(?Target $target): static
    {
        $this->target = $target;

        return $this;
    }

    public function getMethod(): ?string
    {
        return $this->method;
    }

    public function setMethod(?string $method): static
    {
        $this->method = $method;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function getHeaders(): ?string
    {
        return $this->headers;
    }

    public function setHeaders(?string $headers): static
    {
        $this->headers = $headers;

        return $this;
    }

    public function getBody(): ?string
    {
        return $this->body;
    }

    public function setBody(?string $body): static
    {
        $this->body = $body;

        return $this;
    }

    public function getContentType(): ?string
    {
        return $this->content_type;
    }

    public function setContentType(string $content_type): static
    {
        $this->content_type = $content_type;

        return $this;
    }

    public function getAuthType(): ?string
    {
        return $this->auth_type;
    }

    public function setAuthType(string $authType): static
    {
        $this->auth_type = $authType;

        return $this;
    }

    public function getAuthUser(): ?string
    {
        return $this->auth_user;
    }

    public function setAuthUser(?string $auth_user): static
    {
        $this->auth_user = $auth_user;

        return $this;
    }

    public function getAuthPass(): ?string
    {
        return $this->auth_pass;
    }

    public function setAuthPass(?string $auth_pass): static
    {
        $this->auth_pass = $auth_pass;

        return $this;
    }

    public function getAuthToken(): ?string
    {
        return $this->auth_token;
    }

    public function setAuthToken(?string $auth_token): static
    {
        $this->auth_token = $auth_token;

        return $this;
    }

    public function getProxy(): ?string
    {
        return $this->proxy;
    }

    public function setProxy(?string $proxy): static
    {
        $this->proxy = $proxy;

        return $this;
    }

    public function getProxyType(): ?string
    {
        return $this->proxy_type;
    }

    public function setProxyType(?string $proxy_type): static
    {
        $this->proxy_type = $proxy_type;

        return $this;
    }

    public function getProxyUser(): ?string
    {
        return $this->proxy_user;
    }

    public function setProxyUser(?string $proxy_user): static
    {
        $this->proxy_user = $proxy_user;

        return $this;
    }

    public function getProxyPass(): ?string
    {
        return $this->proxy_pass;
    }

    public function setProxyPass(?string $proxy_pass): static
    {
        $this->proxy_pass = $proxy_pass;

        return $this;
    }

    public function isSslVerifyPeer(): ?bool
    {
        return $this->ssl_verify_peer;
    }

    public function setSslVerifyPeer(?bool $ssl_verify_peer): static
    {
        $this->ssl_verify_peer = $ssl_verify_peer;

        return $this;
    }

    public function isSslVerifyHost(): ?bool
    {
        return $this->ssl_verify_host;
    }

    public function setSslVerifyHost(?bool $ssl_verify_host): static
    {
        $this->ssl_verify_host = $ssl_verify_host;

        return $this;
    }

    public function getCaBundlePath(): ?string
    {
        return $this->ca_bundle_path;
    }

    public function setCaBundlePath(?string $ca_bundle_path): static
    {
        $this->ca_bundle_path = $ca_bundle_path;

        return $this;
    }

    public function getClientCertPath(): ?string
    {
        return $this->client_cert_path;
    }

    public function setClientCertPath(?string $client_cert_path): static
    {
        $this->client_cert_path = $client_cert_path;

        return $this;
    }

    public function getClientKeyPath(): ?string
    {
        return $this->client_key_path;
    }

    public function setClientKeyPath(?string $client_key_path): static
    {
        $this->client_key_path = $client_key_path;

        return $this;
    }

    public function isFollowRedirect(): ?bool
    {
        return $this->follow_redirect;
    }

    public function setFollowRedirect(?bool $follow_redirect): static
    {
        $this->follow_redirect = $follow_redirect;

        return $this;
    }

    public function getMaxRedirects(): ?int
    {
        return $this->max_redirects;
    }

    public function setMaxRedirects(?int $max_redirects): static
    {
        $this->max_redirects = $max_redirects;

        return $this;
    }

    public function getTimeoutSeconds(): ?int
    {
        return $this->timeout_seconds;
    }

    public function setTimeoutSeconds(?int $timeout_seconds): static
    {
        $this->timeout_seconds = $timeout_seconds;

        return $this;
    }

    public function getConnectTimeoutSeconds(): ?int
    {
        return $this->connect_timeout_seconds;
    }

    public function setConnectTimeoutSeconds(?int $connect_timeout_seconds): static
    {
        $this->connect_timeout_seconds = $connect_timeout_seconds;

        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->user_agent;
    }

    public function setUserAgent(?string $user_agent): static
    {
        $this->user_agent = $user_agent;

        return $this;
    }

    public function getResolveOverride(): ?string
    {
        return $this->resolve_override;
    }

    public function setResolveOverride(?string $resolve_override): static
    {
        $this->resolve_override = $resolve_override;

        return $this;
    }

    public function getMaxRetries(): ?int
    {
        return $this->max_retries;
    }

    public function setMaxRetries(?int $max_retries): static
    {
        $this->max_retries = $max_retries;

        return $this;
    }

    public function getRetryDelayMs(): ?int
    {
        return $this->retry_delay_ms;
    }

    public function setRetryDelayMs(?int $retry_delay_ms): static
    {
        $this->retry_delay_ms = $retry_delay_ms;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updated_at): static
    {
        $this->updated_at = $updated_at;

        return $this;
    }
}
