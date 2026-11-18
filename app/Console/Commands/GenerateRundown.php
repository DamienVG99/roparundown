<?php

namespace App\Console\Commands;

use App\Models\HourTemplate;
use App\Rundown\RundownGenerator;
use Illuminate\Console\Command;

class GenerateRundown extends Command
{
    protected $signature = 'rundown:genereer {--uren=6 : Hoeveel uren vooruit}';

    protected $description = 'Rol de komende uren van de rundown uit het standaardsjabloon uit';

    public function handle(RundownGenerator $generator): int
    {
        if (! HourTemplate::query()->where('is_default', true)->exists()) {
            $this->warn('Er is geen standaardsjabloon: stel er een in bij Uursjablonen.');

            return self::SUCCESS;
        }

        $created = $generator->generateAhead(now(), (int) $this->option('uren'));
        $this->info("{$created} uur/uren aangemaakt.");

        return self::SUCCESS;
    }
}
