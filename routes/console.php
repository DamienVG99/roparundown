<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Vangnet: elk uur controleren of alle uren van de uitzendperiode klaarstaan (bestaande uren blijven ongemoeid).
Schedule::command('rundown:genereer')->hourly()->withoutOverlapping();
