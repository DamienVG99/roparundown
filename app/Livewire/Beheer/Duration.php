<?php

namespace App\Livewire\Beheer;

/** Duur invoeren als "mm:ss" (of alleen minuten) en weer tonen. */
final class Duration
{
    public static function parse(string $input): ?int
    {
        $input = trim($input);
        if (preg_match('/^(\d{1,3}):([0-5]\d)$/', $input, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }
        if (preg_match('/^\d{1,3}$/', $input)) {
            return (int) $input * 60;
        }

        return null;
    }

    public static function format(int $seconds): string
    {
        return intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
    }
}
