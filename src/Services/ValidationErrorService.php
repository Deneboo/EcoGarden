<?php

namespace App\Services;

use Symfony\Component\Validator\ConstraintViolationListInterface;

class ValidationErrorService
{
    public function getErrors(ConstraintViolationListInterface $errors): array
    {
        $errorMessages = [];

        foreach ($errors as $error) {
            $errorMessages[] = [
                'field' => $error->getPropertyPath(),
                'message' => $error->getMessage(),
            ];
        }

        return $errorMessages;
    }
}