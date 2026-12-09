<?php

namespace App\Entity;

use App\Repository\AdviceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AdviceRepository::class)]
class Advice
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(
        groups: ['create']
    )]
    #[Assert\Length(
        min: 2,
        max: 1000,
        groups: ['create', 'update']
    )]
    private ?string $description = null;

    #[ORM\Column(length: 2)]
    #[Assert\NotBlank(
        groups: ['create']
    )]
    private array $months = [];

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getMonths(): array
    {
        $months = $this->months;

        return array_unique($months);
    }

    /**
     * @param list<string> $months
     */
    public function setMonths(array $months): static
    {
        $this->months = $months;

        return $this;
    }
}
