<?php

namespace App\Console\Commands;

use App\Models\HourTemplate;
use App\Models\Setting;
use App\Rundown\RundownGenerator;
use Illuminate\Console\Command;

class GenerateRundown extends Command
{
    protected $signature = 'rundown:genereer {--uren= : Alleen de komende N uren in plaats van de hele uitzendperiode}';

    protected $description = 'Zet alle uren van de uitzendperiode klaar uit het standaardsjabloon (bestaande uren blijven ongemoeid)';

    public function handle(RundownGenerator $generator): int
    {
        if (! HourTemplate::query()->where('is_default', true)->exists()) {
            $this->warn('Er is geen standaardsjabloon: stel er een in bij Uursjablonen.');

            return self::SUCCESS;
        }

        if ($this->option('uren') !== null) {
            $created = $generator->generateAhead(now(), (int) $this->option('uren'));
        } else {
            $period = Setting::broadcastPeriod();
            if ($period === null) {
                $this->warn('De uitzendperiode is nog niet ingesteld: doe dat bij Uitzending.');

                return self::SUCCESS;
            }
            $created = $generator->generatePeriod(...$period);
        }

        $this->info("{$created} uur/uren aangemaakt.");

        return self::SUCCESS;
    }
}
