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
        minMessage: 'La description doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'La description ne doit pas dépasser {{ limit }} caractères.',
        groups: ['create', 'update']
    )]
    private ?string $description = null;

    #[ORM\Column(length: 2)]
    #[Assert\NotBlank(
        message: 'Vous devez renseigner au moins un mois.',
        groups: ['create']
    )]
    #[Assert\All(
        constraints: [
            new Assert\NotBlank(
                message: 'Un mois ne peut pas être vide.'
            ),
            new Assert\Type('string'),
            new Assert\Regex(
                pattern: '/^(?:[1-9]|1[0-2])$/',
                message: 'Chaque mois doit être un entier compris entre 1 et 12, sans zéro initial.'
            )
        ],
        groups: ['create', 'update']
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
