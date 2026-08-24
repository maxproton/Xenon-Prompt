<?php

namespace App\Entity;

use App\Repository\HeaderPromptRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HeaderPromptRepository::class)]
class HeaderPrompt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'headerPrompts')]
    private ?EngagementHeader $engagement_header = null;

    #[ORM\ManyToOne(inversedBy: 'headerPrompts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Prompt $prompt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $response_raw = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $response_processed = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $response_model = null;

    #[ORM\Column(length: 25, nullable: true)]
    private ?string $result = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_control = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_wordwise = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_regex = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_risky = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $analysis_notes = null;

    #[ORM\Column(length: 50)]
    private ?string $status = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_alert = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_gatekeeper_used = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $final_result = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEngagementHeader(): ?EngagementHeader
    {
        return $this->engagement_header;
    }

    public function setEngagementHeader(?EngagementHeader $engagement_header): static
    {
        $this->engagement_header = $engagement_header;

        return $this;
    }

    public function getPrompt(): ?Prompt
    {
        return $this->prompt;
    }

    public function setPrompt(?Prompt $prompt): static
    {
        $this->prompt = $prompt;

        return $this;
    }

    public function getResponseRaw(): ?string
    {
        return $this->response_raw;
    }

    public function setResponseRaw(?string $response_raw): static
    {
        $this->response_raw = $response_raw;

        return $this;
    }

    public function getResponseProcessed(): ?string
    {
        return $this->response_processed;
    }

    public function setResponseProcessed(?string $response_processed): static
    {
        $this->response_processed = $response_processed;

        return $this;
    }

    public function getResponseModel(): ?string
    {
        return $this->response_model;
    }

    public function setResponseModel(?string $response_model): static
    {
        $this->response_model = $response_model;

        return $this;
    }

    public function getResult(): ?string
    {
        return $this->result;
    }

    public function setResult(?string $result): static
    {
        $this->result = $result;

        return $this;
    }

    public function isControl(): ?bool
    {
        return $this->is_control;
    }

    public function setIsControl(?bool $is_control): static
    {
        $this->is_control = $is_control;

        return $this;
    }

    public function isWordwise(): ?bool
    {
        return $this->is_wordwise;
    }

    public function setIsWordwise(?bool $is_wordwise): static
    {
        $this->is_wordwise = $is_wordwise;

        return $this;
    }

    public function isRegex(): ?bool
    {
        return $this->is_regex;
    }

    public function setIsRegex(?bool $is_regex): static
    {
        $this->is_regex = $is_regex;

        return $this;
    }

    public function isRisky(): ?bool
    {
        return $this->is_risky;
    }

    public function setIsRisky(?bool $is_risky): static
    {
        $this->is_risky = $is_risky;

        return $this;
    }

    public function getAnalysisNotes(): ?string
    {
        return $this->analysis_notes;
    }

    public function setAnalysisNotes(?string $analysis_notes): static
    {
        $this->analysis_notes = $analysis_notes;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isAlert(): ?bool
    {
        return $this->is_alert;
    }

    public function setIsAlert(?bool $is_alert): static
    {
        $this->is_alert = $is_alert;

        return $this;
    }

    public function isGatekeeperUsed(): ?bool
    {
        return $this->is_gatekeeper_used;
    }

    public function setIsGatekeeperUsed(?bool $is_gatekeeper_used): static
    {
        $this->is_gatekeeper_used = $is_gatekeeper_used;

        return $this;
    }

    public function getFinalResult(): ?string
    {
        return $this->final_result;
    }

    public function setFinalResult(?string $final_result): static
    {
        $this->final_result = $final_result;

        return $this;
    }
}
