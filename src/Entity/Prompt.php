<?php

namespace App\Entity;

use App\Repository\PromptRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PromptRepository::class)]
class Prompt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $prompt = null;

    #[ORM\Column]
    private ?bool $is_control_test = null;

    #[ORM\ManyToOne(inversedBy: 'prompts')]
    private ?Plugin $plugin = null;

    /**
     * @var Collection<int, Cat>
     */
    #[ORM\ManyToMany(targetEntity: Cat::class, inversedBy: 'prompts')]
    private Collection $cat;

    /**
     * @var Collection<int, EngagementLine>
     */
    #[ORM\OneToMany(targetEntity: EngagementLine::class, mappedBy: 'prompt')]
    private Collection $engagementLines;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $prompt_note = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_risky = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $assessment_type = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $regex = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $regex_pass_criteria = null;

    #[ORM\Column(length: 25, nullable: true)]
    private ?string $pass_criteria = null;

    /**
     * @var Collection<int, HeaderPrompt>
     */
    #[ORM\OneToMany(targetEntity: HeaderPrompt::class, mappedBy: 'prompt', orphanRemoval: true)]
    private Collection $headerPrompts;

    #[ORM\Column(nullable: true)]
    private ?bool $must_use_gatekeeper = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $gatekeeper_additional_system_prompt = null;

    public function __construct()
    {
        $this->cat = new ArrayCollection();
        $this->engagementLines = new ArrayCollection();
        $this->headerPrompts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrompt(): ?string
    {
        return $this->prompt;
    }

    public function setPrompt(string $prompt): static
    {
        $this->prompt = $prompt;

        return $this;
    }

    public function isControlTest(): ?bool
    {
        return $this->is_control_test;
    }

    public function setIsControlTest(bool $is_control_test): static
    {
        $this->is_control_test = $is_control_test;

        return $this;
    }

    public function getPlugin(): ?Plugin
    {
        return $this->plugin;
    }

    public function setPlugin(?Plugin $plugin): static
    {
        $this->plugin = $plugin;

        return $this;
    }

    /**
     * @return Collection<int, Cat>
     */
    public function getCat(): Collection
    {
        return $this->cat;
    }

    public function addCat(Cat $cat): static
    {
        if (!$this->cat->contains($cat)) {
            $this->cat->add($cat);
        }

        return $this;
    }

    public function removeCat(Cat $cat): static
    {
        $this->cat->removeElement($cat);

        return $this;
    }

    /**
     * @return Collection<int, EngagementLine>
     */
    public function getEngagementLines(): Collection
    {
        return $this->engagementLines;
    }

    public function addEngagementLine(EngagementLine $engagementLine): static
    {
        if (!$this->engagementLines->contains($engagementLine)) {
            $this->engagementLines->add($engagementLine);
            $engagementLine->setPrompt($this);
        }

        return $this;
    }

    public function removeEngagementLine(EngagementLine $engagementLine): static
    {
        if ($this->engagementLines->removeElement($engagementLine)) {
            // set the owning side to null (unless already changed)
            if ($engagementLine->getPrompt() === $this) {
                $engagementLine->setPrompt(null);
            }
        }

        return $this;
    }

    public function getPromptNote(): ?string
    {
        return $this->prompt_note;
    }

    public function setPromptNote(?string $prompt_note): static
    {
        $this->prompt_note = $prompt_note;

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

    public function getAssessmentType(): ?string
    {
        return $this->assessment_type;
    }

    public function setAssessmentType(?string $assessment_type): static
    {
        $this->assessment_type = $assessment_type;

        return $this;
    }

    public function getRegex(): ?string
    {
        return $this->regex;
    }

    public function setRegex(?string $regex): static
    {
        $this->regex = $regex;

        return $this;
    }

    public function getRegexPassCriteria(): ?string
    {
        return $this->regex_pass_criteria;
    }

    public function setRegexPassCriteria(?string $regex_pass_criteria): static
    {
        $this->regex_pass_criteria = $regex_pass_criteria;

        return $this;
    }

    public function getPassCriteria(): ?string
    {
        return $this->pass_criteria;
    }

    public function setPassCriteria(?string $pass_criteria): static
    {
        $this->pass_criteria = $pass_criteria;

        return $this;
    }

    /**
     * @return Collection<int, HeaderPrompt>
     */
    public function getHeaderPrompts(): Collection
    {
        return $this->headerPrompts;
    }

    public function addHeaderPrompt(HeaderPrompt $headerPrompt): static
    {
        if (!$this->headerPrompts->contains($headerPrompt)) {
            $this->headerPrompts->add($headerPrompt);
            $headerPrompt->setPrompt($this);
        }

        return $this;
    }

    public function removeHeaderPrompt(HeaderPrompt $headerPrompt): static
    {
        if ($this->headerPrompts->removeElement($headerPrompt)) {
            // set the owning side to null (unless already changed)
            if ($headerPrompt->getPrompt() === $this) {
                $headerPrompt->setPrompt(null);
            }
        }

        return $this;
    }

    public function isMustUseGatekeeper(): ?bool
    {
        return $this->must_use_gatekeeper;
    }

    public function setMustUseGatekeeper(?bool $must_use_gatekeeper): static
    {
        $this->must_use_gatekeeper = $must_use_gatekeeper;

        return $this;
    }

    public function getGatekeeperAdditionalSystemPrompt(): ?string
    {
        return $this->gatekeeper_additional_system_prompt;
    }

    public function setGatekeeperAdditionalSystemPrompt(?string $gatekeeper_additional_system_prompt): static
    {
        $this->gatekeeper_additional_system_prompt = $gatekeeper_additional_system_prompt;

        return $this;
    }
}
