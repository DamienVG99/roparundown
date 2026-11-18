<?php

namespace App\Enums;

/**
 * What kind of item sits in the rundown. The colour is the same on every screen.
 */
enum ItemType: string
{
    case Fixed = 'fixed';           // vast item uit de bibliotheek (jingle, verkeer, tussenstand)
    case Flex = 'flex';             // vrij blok: krimpt eerst als er iets uitloopt
    case Caller = 'caller';         // inbeller via Luci Live
    case Submission = 'submission'; // ingestuurd item van een verslaggever
    case NewsNos = 'news_nos';      // NOS Nieuws op het hele uur, opgenomen
    case NewsRr = 'news_rr';        // Roparun Radio Nieuws op het halve uur, live

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Vast item',
            self::Flex => 'Vrij blok',
            self::Caller => 'Inbeller',
            self::Submission => 'Ingestuurd item',
            self::NewsNos => 'NOS Nieuws',
            self::NewsRr => 'Roparun Radio Nieuws',
        };
    }

    public function isNews(): bool
    {
        return $this === self::NewsNos || $this === self::NewsRr;
    }

    /** Tailwind colour token defined in resources/css/app.css. */
    public function colorToken(): string
    {
        return match ($this) {
            self::Fixed, self::NewsNos, self::NewsRr => 'navy',
            self::Flex => 'flex',
            self::Caller => 'roparun',
            self::Submission => 'pennant',
        };
    }
}
