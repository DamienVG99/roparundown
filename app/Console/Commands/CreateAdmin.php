<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Maakt het eerste eindredactie-account aan op een lege productie-omgeving,
 * zonder de demo-gegevens uit de seeder.
 */
class CreateAdmin extends Command
{
    protected $signature = 'rundown:maak-beheerder {naam} {email} {--wachtwoord= : Laat leeg om er een te laten verzinnen}';

    protected $description = 'Maak een eindredactie-account aan (voor de eerste keer inloggen)';

    public function handle(): int
    {
        $email = $this->argument('email');

        if (User::where('email', $email)->exists()) {
            $this->error("Er bestaat al een account met {$email}.");

            return self::FAILURE;
        }

        $password = $this->option('wachtwoord') ?: str()->random(16);

        User::create([
            'name' => $this->argument('naam'),
            'email' => $email,
            'role' => Role::Eindredactie,
            'password' => $password,
        ]);

        $this->info("Account aangemaakt voor {$email}.");

        if (! $this->option('wachtwoord')) {
            $this->line("Wachtwoord: {$password}");
        }

        return self::SUCCESS;
    }
}
