# Afspraken voor dit project

Roparun Radio rundownsysteem. Laravel 12 + Livewire 3 + Reverb + Tailwind 4. Zie README.md voor de achtergrond.

## Taal
- Gebruikersinterface en uitleg in het Nederlands. Code (klassen, variabelen) in het Engels, commentaar mag Nederlands.
- Eigenaar Damiën leest de code zelf: houd het eenvoudig en standaard Laravel. Geen extra frameworks zonder overleg.

## Gedeelde basis (niet zonder overleg aanpassen)
Deze bestanden zijn gedeeld door alle werkpakketten. Breid ze alleen uit als het echt moet, en dan klein:
- `database/migrations/2026_11_18_000100_create_rundown_tables.php` — het datamodel. Nieuwe kolommen: maak een **nieuwe** migratie in je eigen werkpakket, wijzig deze niet.
- `app/Models/*`, `app/Enums/*` — modellen en enums. Relaties of helpers toevoegen mag; bestaande niet veranderen.
- `app/Rundown/Timeline.php`, `TimelineEntry.php`, `RundownQuery.php` — het rekenwerk. Alle schermen gebruiken dit.
- `app/Rundown/Actions/PlaceInFlexBlock.php` — een inbeller of ingestuurd item in een vrij blok zetten.
- `app/Events/RundownUpdated.php`, `InboxUpdated.php`, `routes/channels.php` — live updates via Reverb.
- `resources/views/components/layouts/*`, `resources/css/app.css` — layout en huisstijl.
- `routes/web.php` — laadt alleen de route-bestanden hieronder.

## Werkpakketten en wie wat bezit
| Werkpakket | Bezit |
| --- | --- |
| Uursjablonen en vaste items | `routes/beheer.php`, `app/Livewire/Beheer/*`, `resources/views/livewire/beheer/*`, `app/Rundown/Generator*` |
| Rundown voor de regie | `routes/regie.php`, `app/Livewire/Regie/*`, `resources/views/livewire/regie/*`, `app/Rundown/Actions/*` (behalve PlaceInFlexBlock) |
| Schermen (redactie, DJ, nieuwslezers) | `routes/schermen.php`, `app/Livewire/Schermen/*`, `resources/views/livewire/schermen/*` |
| Insturen en inbox | `routes/insturen.php`, `app/Livewire/Insturen/*`, `app/Http/Controllers/Upload*`, `resources/views/livewire/insturen/*`, `resources/js/upload*` |

Tests van een werkpakket staan in `tests/Feature/<Werkpakket>/`.

## Live updates
- Na elke wijziging aan de rundown: `RundownUpdated::dispatch('reden')`. Schermen luisteren op private channel `rundown`, event `.rundown.updated`, en halen daarna zelf de stand op via `RundownQuery::timeline(now())`.
- Inbox of inbellers gewijzigd: `InboxUpdated::dispatch()` op channel `inbox`.
- In Livewire: `#[On('echo-private:rundown,.rundown.updated')]`.

## Huisstijl
Kleuren alleen via de Tailwind-namen uit `resources/css/app.css`: `roparun`, `navy`, `night`, `live`, `pennant`, `flex`, `muted`, `surface`, `line`. Koppen met `heading-roparun`. Rood (`live`) alleen voor "nu live" en de belangrijkste knop.
Ontwerpen van alle schermen: https://claude.ai/artifact/9ULncoKyFEtCXvpTjeq9tD

## Testen
`php artisan test`. Tests draaien op SQLite in het geheugen.
