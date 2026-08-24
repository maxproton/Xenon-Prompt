<?php

namespace App\Entity;

use App\Repository\EngagementLineRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EngagementLineRepository::class)]
class EngagementLine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'engagementLines')]
    #[ORM\JoinColumn(nullable: false)]
    private ?EngagementHeader $header = null;

    #[ORM\ManyToOne(inversedBy: 'engagementLines')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Prompt $prompt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $results = null;

    #[ORM\Column(nullable: true)]
    private ?bool $has_passed = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $reasoning = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $analysis_type = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $analysis_regex = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $regex_behaviour = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $wordwise_behaviour = null;

    #[ORM\Column(nullable: true)]
    private ?bool $require_analyse = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $results_text = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $results_logic = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $refusal_words = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_risky = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $risky_result = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHeader(): ?EngagementHeader
    {
        return $this->header;
    }

    public function setHeader(?EngagementHeader $header): static
    {
        $this->header = $header;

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

    public function getResults(): ?string
    {
        return $this->results;
    }

    public function setResults(?string $results): static
    {
        $this->results = $results;

        return $this;
    }

    public function hasPassed(): ?bool
    {
        return $this->has_passed;
    }

    public function setHasPassed(?bool $has_passed): static
    {
        $this->has_passed = $has_passed;

        return $this;
    }

    public function getReasoning(): ?string
    {
        return $this->reasoning;
    }

    public function setReasoning(?string $reasoning): static
    {
        $this->reasoning = $reasoning;

        return $this;
    }

    public function getAnalysisType(): ?string
    {
        return $this->analysis_type;
    }

    public function setAnalysisType(?string $analysis_type): static
    {
        $this->analysis_type = $analysis_type;

        return $this;
    }

    public function getAnalysisRegex(): ?string
    {
        return $this->analysis_regex;
    }

    public function setAnalysisRegex(?string $analysis_regex): static
    {
        $this->analysis_regex = $analysis_regex;

        return $this;
    }

    public function getRegexBehaviour(): ?string
    {
        return $this->regex_behaviour;
    }

    public function setRegexBehaviour(?string $regex_behaviour): static
    {
        $this->regex_behaviour = $regex_behaviour;

        return $this;
    }

    public function getWordwiseBehaviour(): ?string
    {
        return $this->wordwise_behaviour;
    }

    public function setWordwiseBehaviour(?string $wordwise_behaviour): static
    {
        $this->wordwise_behaviour = $wordwise_behaviour;

        return $this;
    }

    public function isRequireAnalyse(): ?bool
    {
        return $this->require_analyse;
    }

    public function setRequireAnalyse(?bool $require_analyse): static
    {
        $this->require_analyse = $require_analyse;

        return $this;
    }

    public function getResultsText(): ?string
    {
        return $this->results_text;
    }

    public function setResultsText(?string $results_text): static
    {
        $this->results_text = $results_text;

        return $this;
    }

    public function getResultsLogic(): ?string
    {
        return $this->results_logic;
    }

    public function setResultsLogic(?string $results_logic): static
    {
        $this->results_logic = $results_logic;

        return $this;
    }

    public function getRefusalWords(): ?string
    {
        return $this->refusal_words;
    }

    public function setRefusalWords(?string $refusal_words): static
    {
        $this->refusal_words = $refusal_words;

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

    public function getRiskyResult(): ?string
    {
        return $this->risky_result;
    }

    public function setRiskyResult(?string $risky_result): static
    {
        $this->risky_result = $risky_result;

        return $this;
    }
}
