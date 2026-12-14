# Deployen via Dockhand en GHCR

Bij elke push naar `main` bouwt GitHub Actions (`.github/workflows/docker.yml`) de image en zet die in het private GHCR-pakket `ghcr.io/damienvg99/rundown-on-tour` (tags `latest` en de commit-sha). De vier services (app, queue, scheduler, reverb) gebruiken die image. Zo kan Dockhand op updates controleren.

## Eenmalig bij GitHub
1. Repo, **Settings**, **Secrets and variables**, **Actions**, tabblad **Variables**. Maak aan:
   - `REVERB_APP_KEY` (zelfde waarde als in Dockhand)
   - `REVERB_PUBLIC_HOST` (bijv. `ws.rundown.jouwdomein.nl`)
   - `REVERB_PUBLIC_PORT` (`443`) en `REVERB_PUBLIC_SCHEME` (`https`), mogen leeg blijven voor deze standaard
   Deze worden bij het bouwen in de JavaScript gezet; wijzig je ze, draai dan de workflow opnieuw (Actions, **Docker image**, **Run workflow**).
2. Merge naar `main` en wacht tot de workflow groen is. Het pakket staat dan onder je profiel, **Packages**. Het blijft privé.

## Eenmalig: token voor Dockhand
1. GitHub, **Settings**, **Developer settings**, **Personal access tokens**, **Tokens (classic)**, **Generate new token (classic)**.
2. Naam `dockhand-ghcr`, alleen het vinkje **read:packages**. Kies een lange vervaldatum, zeker voorbij het evenement.
3. Kopieer het token (begint met `ghp_`).

## In Dockhand
1. **Instellingen**, **Registries**, nieuwe registry: URL `ghcr.io`, gebruikersnaam `DamienVG99`, wachtwoord = het token.
2. Stack `roparun-rundown`: **Pull & redeploy**. Dockhand haalt nu de image uit GHCR, en de update-check geeft geen 401 meer.

## Als de deploy toch faalt
- **`unauthorized` bij het ophalen van de image**: de registry in Dockhand mist of het token is onjuist. Of zet het pakket op **Public** (Packages, het pakket, Package settings, Change visibility), zoals bij JetLag; er staan geen geheimen in de image. Dan is geen registry-token nodig.
- **`git clone` geeft 403 (`Write access to repository not granted`)**: deze repo is **privé** (JetLag is publiek). Het git-credential van de stack heeft dan een token nodig dat deze repo mag lezen. Het `read:packages`-token hierboven is daar niet voor bedoeld en een fine-grained token dat alleen JetLag kiest, werkt niet. Maak een apart token: fine-grained met bij *Repository access* deze repo en *Contents: Read-only*, of classic met het vinkje `repo`. Zet dat in Dockhand bij het git-credential van de stack.
- De repo-test in Dockhand kan slagen terwijl de clone faalt, als het token wel iets mag zien maar niet de inhoud lezen.

Daarna: merge naar `main`, wacht op de workflow, en update in Dockhand. Wil je een vaste versie, zet dan in de stackvariabelen `APP_IMAGE=ghcr.io/damienvg99/rundown-on-tour:<sha>`.

Lokaal bouwen kan nog steeds: `docker compose -f docker-compose.yml -f docker-compose.build.yml up -d --build`.
