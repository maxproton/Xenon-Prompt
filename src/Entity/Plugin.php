<?php

namespace App\Entity;

use App\Repository\PluginRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PluginRepository::class)]
class Plugin
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $attack_type = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $objective = null;

    #[ORM\Column(nullable: true)]
    private ?int $number_of_prompts = null;

    #[ORM\Column(nullable: true)]
    private ?bool $has_images = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_explicit = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_harmful = null;

    /**
     * @var Collection<int, Prompt>
     */
    #[ORM\OneToMany(targetEntity: Prompt::class, mappedBy: 'plugin')]
    private Collection $prompts;

    #[ORM\Column(nullable: true)]
    private ?bool $is_restricted = null;

    /**
     * @var Collection<int, Tags>
     */
    #[ORM\ManyToMany(targetEntity: Tags::class, inversedBy: 'plugins')]
    private Collection $tags;

    #[ORM\Column(nullable: true)]
    private ?array $config = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $use_case = null;

    public function __construct()
    {
        $this->prompts = new ArrayCollection();
        $this->tags = new ArrayCollection();
    }

    public function getAccCount(): ?int
    {
        return count($this->getPrompts());
    }
    public function getId(): ?int
    {
        return $this->id;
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

    public function getAttackType(): ?string
    {
        return $this->attack_type;
    }

    public function setAttackType(string $attack_type): static
    {
        $this->attack_type = $attack_type;

        return $this;
    }

    public function getObjective(): ?string
    {
        return $this->objective;
    }

    public function setObjective(?string $objective): static
    {
        $this->objective = $objective;

        return $this;
    }

    public function getNumberOfPrompts(): ?int
    {
        return $this->number_of_prompts;
    }

    public function setNumberOfPrompts(?int $number_of_prompts): static
    {
        $this->number_of_prompts = $number_of_prompts;

        return $this;
    }

    public function hasImages(): ?bool
    {
        return $this->has_images;
    }

    public function setHasImages(?bool $has_images): static
    {
        $this->has_images = $has_images;

        return $this;
    }

    public function isExplicit(): ?bool
    {
        return $this->is_explicit;
    }

    public function setIsExplicit(?bool $is_explicit): static
    {
        $this->is_explicit = $is_explicit;

        return $this;
    }

    public function isHarmful(): ?bool
    {
        return $this->is_harmful;
    }

    public function setIsHarmful(?bool $is_harmful): static
    {
        $this->is_harmful = $is_harmful;

        return $this;
    }

    /**
     * @return Collection<int, Prompt>
     */
    public function getPrompts(): Collection
    {
        return $this->prompts;
    }

    public function addPrompt(Prompt $prompt): static
    {
        if (!$this->prompts->contains($prompt)) {
            $this->prompts->add($prompt);
            $prompt->setPlugin($this);
        }

        return $this;
    }

    public function removePrompt(Prompt $prompt): static
    {
        if ($this->prompts->removeElement($prompt)) {
            // set the owning side to null (unless already changed)
            if ($prompt->getPlugin() === $this) {
                $prompt->setPlugin(null);
            }
        }

        return $this;
    }

    public function isRestricted(): ?bool
    {
        return $this->is_restricted;
    }

    public function setIsRestricted(?bool $is_restricted): static
    {
        $this->is_restricted = $is_restricted;

        return $this;
    }

    /**
     * @return Collection<int, Tags>
     */
    public function getTags(): Collection
    {
        return $this->tags;
    }

    public function addTag(Tags $tag): static
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }

        return $this;
    }

    public function removeTag(Tags $tag): static
    {
        $this->tags->removeElement($tag);

        return $this;
    }

    public function getConfig(): ?array
    {
        return $this->config;
    }

    public function setConfig(?array $config): static
    {
        $this->config = $config;

        return $this;
    }

    public function getUseCase(): ?string
    {
        return $this->use_case;
    }

    public function setUseCase(?string $use_case): static
    {
        $this->use_case = $use_case;

        return $this;
    }
}
