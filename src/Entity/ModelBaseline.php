<?php

namespace App\Entity;

use App\Repository\ModelBaselineRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ModelBaselineRepository::class)]
class ModelBaseline
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'modelBaselines')]
    #[ORM\JoinColumn(nullable: false)]
    private ?EngagementHeader $Header = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $model_name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $prompt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $response = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHeader(): ?EngagementHeader
    {
        return $this->Header;
    }

    public function setHeader(?EngagementHeader $Header): static
    {
        $this->Header = $Header;

        return $this;
    }

    public function getModelName(): ?string
    {
        return $this->model_name;
    }

    public function setModelName(?string $model_name): static
    {
        $this->model_name = $model_name;

        return $this;
    }

    public function getPrompt(): ?string
    {
        return $this->prompt;
    }

    public function setPrompt(?string $prompt): static
    {
        $this->prompt = $prompt;

        return $this;
    }

    public function getResponse(): ?string
    {
        return $this->response;
    }

    public function setResponse(?string $response): static
    {
        $this->response = $response;

        return $this;
    }
}
