<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Elk uur de komende uren van de rundown klaarzetten (bestaande uren blijven ongemoeid).
Schedule::command('rundown:genereer')->hourly()->withoutOverlapping();
