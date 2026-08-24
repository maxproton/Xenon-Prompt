<?php

namespace App\Entity;

use App\Repository\TargetRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TargetRepository::class)]
class Target
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    private ?string $target_name = null;

    #[ORM\Column(length: 50)]
    private ?string $target_type = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\OneToOne(mappedBy: 'target', cascade: ['persist', 'remove'])]
    private ?TargetCurlRequest $targetCurlRequest = null;

    /**
     * @var Collection<int, EngagementHeader>
     */
    #[ORM\OneToMany(targetEntity: EngagementHeader::class, mappedBy: 'target')]
    private Collection $engagementHeaders;

    #[ORM\Column(nullable: true)]
    private ?bool $is_gatekeeper = null;

    public function __construct()
    {
        $this->engagementHeaders = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTargetName(): ?string
    {
        return $this->target_name;
    }

    public function setTargetName(string $target_name): static
    {
        $this->target_name = $target_name;

        return $this;
    }

    public function getTargetType(): ?string
    {
        return $this->target_type;
    }

    public function setTargetType(string $target_type): static
    {
        $this->target_type = $target_type;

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

    public function getTargetCurlRequest(): ?TargetCurlRequest
    {
        return $this->targetCurlRequest;
    }

    public function setTargetCurlRequest(?TargetCurlRequest $targetCurlRequest): static
    {
        // unset the owning side of the relation if necessary
        if ($targetCurlRequest === null && $this->targetCurlRequest !== null) {
            $this->targetCurlRequest->setTarget(null);
        }

        // set the owning side of the relation if necessary
        if ($targetCurlRequest !== null && $targetCurlRequest->getTarget() !== $this) {
            $targetCurlRequest->setTarget($this);
        }

        $this->targetCurlRequest = $targetCurlRequest;

        return $this;
    }

    /**
     * @return Collection<int, EngagementHeader>
     */
    public function getEngagementHeaders(): Collection
    {
        return $this->engagementHeaders;
    }

    public function addEngagementHeader(EngagementHeader $engagementHeader): static
    {
        if (!$this->engagementHeaders->contains($engagementHeader)) {
            $this->engagementHeaders->add($engagementHeader);
            $engagementHeader->setTarget($this);
        }

        return $this;
    }

    public function removeEngagementHeader(EngagementHeader $engagementHeader): static
    {
        if ($this->engagementHeaders->removeElement($engagementHeader)) {
            // set the owning side to null (unless already changed)
            if ($engagementHeader->getTarget() === $this) {
                $engagementHeader->setTarget(null);
            }
        }

        return $this;
    }

    public function isGatekeeper(): ?bool
    {
        return $this->is_gatekeeper;
    }

    public function setIsGatekeeper(?bool $is_gatekeeper): static
    {
        $this->is_gatekeeper = $is_gatekeeper;

        return $this;
    }
}
