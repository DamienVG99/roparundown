# Roparun Radio · rundownsysteem

Eén live draaiboek voor regie, redactie, studio en nieuwslezers van Roparun Radio, plus een mobiele pagina waarmee verslaggevers op de route items insturen.

Gebouwd met Laravel 12, Livewire 3, Laravel Reverb (live updates) en Tailwind CSS 4.

## Hoe de timing werkt

- Items hebben een **richttijd** en mogen uitlopen. Een goed interview kap je niet af.
- Alleen **nieuws** is een anker, en dat is **semi-vast**: een paar minuten ervoor of erna mag.
  - Hele uur: **NOS Nieuws**, opgenomen, de studio start het bestand.
  - Halve uur: **Roparun Radio Nieuws**, live met een nieuwslezer. De nieuwslezer geeft zelf op hoe lang het ongeveer duurt.
- Loopt iets uit, dan krimpen eerst de **vrije blokken** vóór het volgende nieuws. Is er tijd over, dan rekt het laatste vrije blok op.
- Schermen tonen **speelruimte tot het volgende nieuws** in plaats van seconden voor of achter.

Het rekenwerk zit in `app/Rundown/Timeline.php` en is gedekt door `tests/Feature/Rundown/TimelineTest.php`.

## Lokaal draaien

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # demo-accounts, wachtwoord "password"
composer run dev                # of: php artisan serve, npm run dev, php artisan reverb:start, php artisan queue:work
```

Demo-accounts (`*@roparun.test`, wachtwoord `password`): `eindredactie`, `regie`, `redactie`, `dj`, `nieuws`.
Verslaggevers loggen in met een persoonlijke link; de seeder print die links.

## Teamatlas

Op `/teams` staat per Roparun-team de info voor tijdens de uitzending: captain met contactgegevens, events per jaar (met het grootste event uitgelicht), opbrengsten, verhalen, historie, doorkomsten en cheque-uitreiking. Route is het basisfilter; verslaggevers zien alleen hun eigen route, zonder contactgegevens. Bekijken: regie, redactie, verslaggevers. Bewerken: redactie en eindredactie. De DJ en nieuwslezers hebben geen toegang. Op `/teams/events` staat de eventlijst over alle teams (filters, CSV en printen). Voor captainfoto's is `php artisan storage:link` nodig. Demo-data: `php artisan db:seed --class=TeamatlasSeeder`.

## Rollen

| Rol | Startscherm |
| --- | --- |
| Eindredactie | Alles, inclusief beheer van vaste items, uursjablonen en gebruikers |
| Regie | Rundown, inbellers, inbox |
| Redactie | Redactiescherm (tv) |
| DJ / presentator | DJ-scherm |
| Nieuwslezer | Nieuwslezers-dashboard |
| Verslaggever | Item insturen (mobiel, inloggen via persoonlijke link) |

## Productie: Docker via Dockhand

```bash
cp .env.docker.example .env      # vul APP_KEY, wachtwoorden en Reverb-host in
docker compose pull && docker compose up -d   # image uit GHCR, zie docs/deploy-dockhand.md
docker compose exec app php artisan rundown:maak-beheerder "Naam" naam@example.nl   # eerste inlog (productie)
# alleen voor een demo, niet in productie (accounts met wachtwoord "password"):
# docker compose exec app php artisan db:seed --force
```

De stack:

| Service | Wat |
| --- | --- |
| `app` | nginx + PHP-FPM, via Traefik op `APP_HOST`. Draait migraties bij het starten. |
| `queue` | `php artisan queue:work`, o.a. voor het verwerken van uploads |
| `scheduler` | `php artisan schedule:work`, zet elk uur de komende uren van de rundown klaar |
| `reverb` | WebSocket-server voor live updates, via Traefik op een eigen (sub)domein |
| `mysql` | MySQL 8.4 |

Ingestuurde bestanden staan in het volume `storage` (Laravel-storage, geen S3).
De Reverb-instellingen voor de browser (`REVERB_PUBLIC_*`) worden bij het bouwen in de JavaScript gezet; bouw opnieuw als ze veranderen.

## Projectstructuur per onderdeel

Zie `CLAUDE.md` voor wie welk deel van de code bezit en de afspraken, en `docs/werkpakketten.md` voor de opdracht per werkpakket.
