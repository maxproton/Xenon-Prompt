<?php

namespace App\Entity;

use App\Repository\RefusalWordsRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RefusalWordsRepository::class)]
class RefusalWords
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $word = null;

    #[ORM\Column]
    private ?int $word_strength = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWord(): ?string
    {
        return $this->word;
    }

    public function setWord(string $word): static
    {
        $this->word = $word;

        return $this;
    }

    public function getWordStrength(): ?int
    {
        return $this->word_strength;
    }

    public function setWordStrength(int $word_strength): static
    {
        $this->word_strength = $word_strength;

        return $this;
    }
}
