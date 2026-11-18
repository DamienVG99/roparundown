# Werkpakketten Roparun Radio rundownsysteem

Repo: DamienVG99/rundown-on-tour. Basis: PR #1 (branch `basis/laravel-fundament`).
Elke thread: branch vanaf `basis/laravel-fundament`; PR met base `basis/laravel-fundament` zolang #1 niet gemerged is, daarna base `main`.
Lees eerst `CLAUDE.md` in de repo (eigendom, gedeelde bestanden niet wijzigen, nieuwe kolommen = eigen migratie, huisstijl).
Ontwerpen: https://claude.ai/artifact/9ULncoKyFEtCXvpTjeq9tD · Plan: https://claude.ai/artifact/ABPKvd5VmjiPiJwgPXgSva
Timing: items mogen uitlopen; alleen nieuws is semi-vast (NOS opgenomen op :00, Roparun Radio Nieuws live op :30, venster 3 min); vrije blokken krimpen eerst. Rekenwerk: `app/Rundown/Timeline.php` + `RundownQuery`.
`package.json`/`composer.json` alleen uitbreiden; bij conflict rebasen.

## 1. Uursjablonen en vaste items beheren
Beheer van vaste items, uursjablonen (slots, volgorde, ankerminuut nieuws), gebruikers en verslaggevers (inloglink genereren/tonen), en een RundownGenerator die uren uit het standaardsjabloon uitrolt (elk uur via scheduler).
Bezit: `routes/beheer.php`, `app/Livewire/Beheer/*`, `app/Rundown/Generator*`, `routes/console.php`.

## 2. Rundown voor de regie
Rundownscherm per uur: slepen (bijv. SortableJS), starten/afronden/overslaan, duur en notitie aanpassen, kop met live-status en speelruimte tot volgend nieuws. Paneel "aan de lijn": inbeller aanmaken (Luci Live-lijn, verslaggever kiezen want Luci Live toont dat niet, locatie, onderwerp, DJ-notitie) en in vrij blok zetten via `PlaceInFlexBlock`. Na elke wijziging `RundownUpdated::dispatch()`.
Bezit: `routes/regie.php`, `app/Livewire/Regie/*`, `app/Rundown/Actions/*` (behalve PlaceInFlexBlock).

## 3. Schermen voor redactie, DJ en nieuwslezers
Redactie-tv (donker, groot: nu live, hoe lang het loopt vs richttijd, hierna, volgend nieuws), DJ-scherm (regienotitie, wie aan de lijn staat), nieuwslezers-dashboard (verwachte tijd + venster, komende bulletins, invoer verwachte lengte → `reader_duration_seconds`, knop "ik sta klaar" → `reader_ready_at`). Live via Reverb, `wire:poll` als terugval.
Bezit: `routes/schermen.php`, `app/Livewire/Schermen/*`.

## 4. Insturen en inbox
Mobiele insturenpagina: meerdere bestanden per item (audio, foto, video, meestal < 3 min), hervatbare uploads in stukjes op de achtergrond (onstabiel internet in Noord-Frankrijk; bijv. Uppy + tus of eigen chunk-endpoint), opslag in Laravel-storage (geen S3), status per bestand. Inbox voor de regie: beluisteren/bekijken, beoordelen, in vrij blok zetten via `PlaceInFlexBlock`, `InboxUpdated` dispatchen.
Bezit: `routes/insturen.php`, `app/Livewire/Insturen/*`, `app/Http/Controllers/Upload*`, `resources/js/upload*`.
