<?php

namespace App\Livewire\Teamatlas;

/** Bedragen worden in centen opgeslagen; hier staat het omrekenen van en naar tekst. */
class Money
{
    public static function format(?int $cents): string
    {
        if ($cents === null) {
            return '–';
        }

        return '€ '.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', '.');
    }

    /** "1.250,50", "1250.50" en "1250" worden allemaal 125050 of 125000 centen. */
    public static function parse(string $text): ?int
    {
        $text = trim(str_replace(['€', ' '], '', $text));
        if ($text === '') {
            return null;
        }

        $text = str_contains($text, ',') ? str_replace(',', '.', str_replace('.', '', $text)) : $text;

        return is_numeric($text) && (float) $text >= 0 ? (int) round((float) $text * 100) : null;
    }

    /** Voor in een invoerveld bij bewerken. */
    public static function input(?int $cents): string
    {
        return $cents === null ? '' : number_format($cents / 100, 2, ',', '');
    }
}
