<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class Pagination
{
    public function __construct(
        #[Assert\Positive(message: 'La page doit être supérieure à 0.')]
        public readonly int $page = 1,
        #[Assert\Range(
            min: 1,
            max: 10,
            notInRangeMessage: 'La limite doit être un nombre entre 1 et 10.'
        )]
        public readonly int $limit = 5,
    ) {}
}