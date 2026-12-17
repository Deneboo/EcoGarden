<?php

namespace App\Utils;

class StringNormalizer
{
    public function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));

        $transliterator = \Transliterator::create(
            'NFD; [:Nonspacing Mark:] Remove; NFC'
        );

        return $transliterator
            ? $transliterator->transliterate($value)
            : $value;
    }
}