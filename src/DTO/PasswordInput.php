<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class PasswordInput
{
    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire', groups: ['create'])]
    #[Assert\Length(
        min: 8,
        minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères',
        groups: ['update', 'create']
    )]
    public ?string $password = null;
}
