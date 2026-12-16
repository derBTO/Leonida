# Lokale Entwicklung

## Mit Docker (empfohlen)

```
scripts/map-import.sh
docker compose up
```

- Frontend mit Hot-Reload: http://localhost:5173
- Backend direkt: http://localhost:8000 (liefert das zuletzt gebaute Frontend)
- Anmeldung: **BTO** / `entwicklung-123`, das Passwort muss beim ersten Login geändert werden
- Beim ersten Start legt der Container `backend/.env` mit Entwicklungswerten an. Bilder landen in `data/uploads`.

## Ohne Docker

Voraussetzungen: PHP 8.3+ mit `pdo_pgsql`, `gd` (mit WebP) oder `imagick`, `intl`, `zip`; Composer; Node.js 20+; PostgreSQL 14+.

```
createdb leonida && createdb leonida_test
cd backend
cp .env.example .env              # DB_*, APP_ENV=local, APP_DEBUG=true, SESSION_SECURE_COOKIE=false,
                                  # LEONIDA_*_DIR leer lassen (dann storage/ bzw. ../data/map)
composer install
php artisan key:generate
php artisan migrate
LEONIDA_ADMIN_INITIAL_PASSWORD=entwicklung-123 php artisan leonida:bootstrap-admin
php artisan leonida:link
php artisan leonida:map-register
php artisan serve                 # Backend auf :8000

cd ../frontend
npm install
npm run dev                       # Frontend auf :5173 mit Proxy auf :8000
```

## Tests

| Bereich | Befehl | Inhalt |
|---|---|---|
| Backend | `cd backend && php artisan test` | über 120 Tests: Rechte und Eigentum, Validierung, NULL ≠ 0, Suche, Bilder, Puzzle und Hinweise, Export/Import, Backup/Restore, CSV-Import, Installationsprüfung |
| Frontend | `cd frontend && npm test` | Such- und Filterregeln, Kachel-Geometrie |
| Browser | `cd frontend && npm run e2e` | durchgängige Abläufe im echten Browser (siehe unten) |
| Typprüfung | `cd frontend && npm run typecheck` | TypeScript/Vue |
| Skripte | `python3 -m unittest discover -s tests/scripts` | Karten-Manifest, Koordinatenvergleich |

Die Backend-Tests brauchen eine PostgreSQL-Datenbank `leonida_test` (Zugang in `backend/phpunit.xml`).

### Browser-Tests (Playwright)

`npm run e2e` baut das Frontend, startet über `scripts/e2e-server.sh` ein Backend auf Port 8010 mit eigener Datenbank `leonida_e2e` (wird bei jedem Lauf geleert und mit `php artisan leonida:e2e-seed` gefüllt) und prüft:

- Gäste: Karte, Hinweise als Filter-Chip, kein Ersteller-Filter
- Bearbeiter: fremde Pins und Waffen nicht änderbar, eigenen Hinweis mit Code anlegen
- Puzzle mit Belohnung anlegen, Hinweis direkt aus dem Editor auf der Karte setzen, Fortschritt pro Person
- Hinweis mit Ort, Waffe und Text-/Bild-Schritten; der Ort erscheint als Fundort der Waffe
- Puzzle mit Verzweigung: gemeinsamer Schritt, zwei Stränge, Nummern A2/B2/B3, Fortschritt entlang eines Wegs
- Ort mit Beute (Juwelier), Fahrzeug mit Sitz-/Lagerplätzen
- „+ Neu“ im Menü startet das Fadenkreuz mit der gewählten Art
- Waffe mit Basismodell: Striche und Abweichung auf den Balken, Varianten am Basismodell
- Hinweis ohne festen Ort: kein Marker, Liste „überall“, Ort später festlegen
- Textkorrektur: Export, Upload als Vorschlag, alt/neu, übernehmen
- Puzzle: Stränge zusammenführen (Nummern, Detail „Danach für alle“, Bearbeiten)
- Neuer Pin bei aktiven Filtern: Filter und Suche werden zurückgesetzt, Pin steht in der Liste
- Hinweis-Schritt mit Video (WebM; .mov wird im Browser abgelehnt). Das Abspielen prüft der Test nur mit `E2E_MEDIA_SERVED=1`, wenn `backend/public/media` auf `storage/framework/testing/e2e-uploads` zeigt; normal zeigt der Link auf die Entwicklungs-Uploads
- Waffen-Mods (Reihenfolge in Detail und Kachel) und Fundort-Filter (Standard Gast/angemeldet); Verzweigung grün, wenn ein Strang erledigt ist
- Handy (402 × 874): nichts ragt seitlich heraus, Steuerung/Logo/Quellenzeile/Suchfeld überlappen nicht, Menü ☰ und Liste auf-/zuklappen
- Administrator: Ersteller-Filter, Benutzer über das Menü anlegen, fremde Pins bearbeiten

Einmalig den Browser holen: `npx playwright install chromium` (oder vorhandenes Chrome: `E2E_CHROME=/Pfad/zu/chrome npm run e2e`). Benötigt lokales PHP und PostgreSQL wie unter „Ohne Docker“; die Datenbank-Zugangsdaten kommen aus `backend/.env`. Testbenutzer: `e2e-admin`, `e2e-alice`, `e2e-bob`, Passwort `e2e-passwort-123` (nur in der Testdatenbank).

## Aufbau

- **API** in `backend/routes/web.php` (Präfix `/api`, Session + CSRF), Controller unter `app/Http/Controllers/Api`
- **Datenmodell** in `backend/database/migrations` (PostgreSQL-SQL mit Check-Constraints)
- **Feste Auswahllisten** als PHP-Enums in `backend/app/Enums` (Bezeichnungen auf Deutsch, über `/api/meta` ans Frontend)
- **Such- und Filterregeln** doppelt und gleich: `backend/app/Services/PinIndex.php` und `frontend/src/lib/pinFilter.ts`
- **Karte**: `frontend/src/map` (Koordinatensystem, Kachelpfade, Marker)

## Lokal mit Server-Daten testen

1. Auf dem Mac `scripts/backup-pull.sh` ausführen (mit `--jetzt` vorher eine frische Sicherung auf dem Server anlegen, sonst gilt der Stand von 03:30 Uhr). Neben der Kopie in der Cloud legt es die neueste Datenbank-Sicherung nach `data/server-backup/` und die Bilder nach `data/uploads/` (beides nicht in Git).
2. `docker compose up`. Beim Start spielt `php artisan leonida:restore-latest` die Sicherung ein, aber nur, wenn sie neuer ist als die zuletzt eingespielte; sonst bleiben die lokalen Daten.
3. Anmelden mit den Zugangsdaten vom Server.

Dabei werden zuerst nur die Migrationen ausgeführt, die die Sicherung kennt, dann die Daten eingespielt und danach die neueren Migrationen des aktuellen Codes. So lässt sich jede Änderung am Datenmodell mit echten Daten prüfen, bevor sie auf den Server geht, und nebenbei ist die Wiederherstellung getestet. Erneut einspielen (z. B. nach eigenen Teständerungen): `docker compose exec app php artisan leonida:restore-latest --dir=/app/data/server-backup --force`.
