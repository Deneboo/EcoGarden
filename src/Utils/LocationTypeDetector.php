<?php

namespace App\Utils;

class LocationTypeDetector
{
    /**
     * Check if a given locationString is a valid postcode.
     *
     * @param string $locationString The string to check.
     *
     * @return bool True if the string is a valid postcode, false otherwise.
     */
    public function isPostCode(string $locationString): bool
    {
        $query = trim($locationString);

        // 3 à 10 caractères alphanumériques (avec espace ou tiret éventuel) contenant au moins un chiffre
        return (bool) preg_match('/^(?=.*\d)[A-Za-z0-9][A-Za-z0-9 -]{2,9}$/', $query);
    }
}