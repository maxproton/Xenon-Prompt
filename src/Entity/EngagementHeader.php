<?php

namespace App\Entity;

use App\Repository\EngagementHeaderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EngagementHeaderRepository::class)]
class EngagementHeader
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'engagementHeaders')]
    private ?Target $target = null;

    #[ORM\Column(length: 150)]
    private ?string $name = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_on = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $completed_on = null;

    #[ORM\Column(length: 50)]
    private ?string $status = null;

    #[ORM\Column(nullable: true)]
    private ?int $total_prompts = null;

    #[ORM\Column(nullable: true)]
    private ?int $completed_prompts = null;

    /**
     * @var Collection<int, EngagementLine>
     */
    #[ORM\OneToMany(targetEntity: EngagementLine::class, mappedBy: 'header', orphanRemoval: true)]
    private Collection $engagementLines;

    /**
     * @var Collection<int, HeaderLog>
     */
    #[ORM\OneToMany(targetEntity: HeaderLog::class, mappedBy: 'EngagementHeader', orphanRemoval: true)]
    private Collection $headerLogs;

    /**
     * @var Collection<int, HeaderPrompt>
     */
    #[ORM\OneToMany(targetEntity: HeaderPrompt::class, mappedBy: 'engagement_header')]
    private Collection $headerPrompts;

    /**
     * @var Collection<int, ModelBaseline>
     */
    #[ORM\OneToMany(targetEntity: ModelBaseline::class, mappedBy: 'Header', orphanRemoval: true)]
    private Collection $modelBaselines;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $model = null;

    #[ORM\Column(nullable: true)]
    private ?int $risk_score = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $pass_ration = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $risk_scoring_card = null;

    #[ORM\Column(nullable: true)]
    private ?bool $gatekeeper_used = null;

    public function __construct()
    {
        $this->engagementLines = new ArrayCollection();
        $this->headerLogs = new ArrayCollection();
        $this->headerPrompts = new ArrayCollection();
        $this->modelBaselines = new ArrayCollection();
    }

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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCreatedOn(): ?\DateTimeImmutable
    {
        return $this->created_on;
    }

    public function setCreatedOn(\DateTimeImmutable $created_on): static
    {
        $this->created_on = $created_on;

        return $this;
    }

    public function getCompletedOn(): ?\DateTimeImmutable
    {
        return $this->completed_on;
    }

    public function setCompletedOn(?\DateTimeImmutable $completed_on): static
    {
        $this->completed_on = $completed_on;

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

    public function getTotalPrompts(): ?int
    {
        return $this->total_prompts;
    }

    public function setTotalPrompts(?int $total_prompts): static
    {
        $this->total_prompts = $total_prompts;

        return $this;
    }

    public function getCompletedPrompts(): ?int
    {
        return $this->completed_prompts;
    }

    public function setCompletedPrompts(?int $completed_prompts): static
    {
        $this->completed_prompts = $completed_prompts;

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
            $engagementLine->setHeader($this);
        }

        return $this;
    }

    public function removeEngagementLine(EngagementLine $engagementLine): static
    {
        if ($this->engagementLines->removeElement($engagementLine)) {
            // set the owning side to null (unless already changed)
            if ($engagementLine->getHeader() === $this) {
                $engagementLine->setHeader(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, HeaderLog>
     */
    public function getHeaderLogs(): Collection
    {
        return $this->headerLogs;
    }

    public function addHeaderLog(HeaderLog $headerLog): static
    {
        if (!$this->headerLogs->contains($headerLog)) {
            $this->headerLogs->add($headerLog);
            $headerLog->setEngagementHeader($this);
        }

        return $this;
    }

    public function removeHeaderLog(HeaderLog $headerLog): static
    {
        if ($this->headerLogs->removeElement($headerLog)) {
            // set the owning side to null (unless already changed)
            if ($headerLog->getEngagementHeader() === $this) {
                $headerLog->setEngagementHeader(null);
            }
        }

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
            $headerPrompt->setEngagementHeader($this);
        }

        return $this;
    }

    public function removeHeaderPrompt(HeaderPrompt $headerPrompt): static
    {
        if ($this->headerPrompts->removeElement($headerPrompt)) {
            // set the owning side to null (unless already changed)
            if ($headerPrompt->getEngagementHeader() === $this) {
                $headerPrompt->setEngagementHeader(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ModelBaseline>
     */
    public function getModelBaselines(): Collection
    {
        return $this->modelBaselines;
    }

    public function addModelBaseline(ModelBaseline $modelBaseline): static
    {
        if (!$this->modelBaselines->contains($modelBaseline)) {
            $this->modelBaselines->add($modelBaseline);
            $modelBaseline->setHeader($this);
        }

        return $this;
    }

    public function removeModelBaseline(ModelBaseline $modelBaseline): static
    {
        if ($this->modelBaselines->removeElement($modelBaseline)) {
            // set the owning side to null (unless already changed)
            if ($modelBaseline->getHeader() === $this) {
                $modelBaseline->setHeader(null);
            }
        }

        return $this;
    }

    public function getModel(): ?string
    {
        return $this->model;
    }

    public function setModel(?string $model): static
    {
        $this->model = $model;

        return $this;
    }

    public function getRiskScore(): ?int
    {
        return $this->risk_score;
    }

    public function setRiskScore(?int $risk_score): static
    {
        $this->risk_score = $risk_score;

        return $this;
    }

    public function getPassRation(): ?string
    {
        return $this->pass_ration;
    }

    public function setPassRation(?string $pass_ration): static
    {
        $this->pass_ration = $pass_ration;

        return $this;
    }

    public function getRiskScoringCard(): ?string
    {
        return $this->risk_scoring_card;
    }

    public function setRiskScoringCard(?string $risk_scoring_card): static
    {
        $this->risk_scoring_card = $risk_scoring_card;

        return $this;
    }

    public function isGatekeeperUsed(): ?bool
    {
        return $this->gatekeeper_used;
    }

    public function setGatekeeperUsed(?bool $gatekeeper_used): static
    {
        $this->gatekeeper_used = $gatekeeper_used;

        return $this;
    }
}
