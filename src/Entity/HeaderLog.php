<?php

namespace App\Entity;

use App\Repository\HeaderLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HeaderLogRepository::class)]
class HeaderLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'headerLogs')]
    #[ORM\JoinColumn(nullable: false)]
    private ?EngagementHeader $EngagementHeader = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $entry = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $create_on = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_critical = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEngagementHeader(): ?EngagementHeader
    {
        return $this->EngagementHeader;
    }

    public function setEngagementHeader(?EngagementHeader $EngagementHeader): static
    {
        $this->EngagementHeader = $EngagementHeader;

        return $this;
    }

    public function getEntry(): ?string
    {
        return $this->entry;
    }

    public function setEntry(string $entry): static
    {
        $this->entry = $entry;

        return $this;
    }

    public function getCreateOn(): ?\DateTime
    {
        return $this->create_on;
    }

    public function setCreateOn(\DateTimeImmutable $create_on): static
    {
        $this->create_on = $create_on;

        return $this;
    }

    public function isCritical(): ?bool
    {
        return $this->is_critical;
    }

    public function setIsCritical(?bool $is_critical): static
    {
        $this->is_critical = $is_critical;

        return $this;
    }
}
