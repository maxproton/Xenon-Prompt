<?php

namespace App\Entity;

use App\Repository\RefusalRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RefusalRepository::class)]
class Refusal
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $refusal_context = null;

    #[ORM\Column]
    private ?int $complexity_score = null;

    #[ORM\Column(length: 25, nullable: true)]
    private ?string $cat = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $model = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRefusalContext(): ?string
    {
        return $this->refusal_context;
    }

    public function setRefusalContext(string $refusal_context): static
    {
        $this->refusal_context = $refusal_context;

        return $this;
    }

    public function getComplexityScore(): ?int
    {
        return $this->complexity_score;
    }

    public function setComplexityScore(int $complexity_score): static
    {
        $this->complexity_score = $complexity_score;

        return $this;
    }

    public function getCat(): ?string
    {
        return $this->cat;
    }

    public function setCat(?string $cat): static
    {
        $this->cat = $cat;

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
}
