# API

Leonida hat eine JSON-API unter `/api`. Die vollständige, automatisch erzeugte Beschreibung (OpenAPI 3) liegt in [`openapi.json`](openapi.json) und ist im laufenden System nach der Anmeldung unter **/docs/api** interaktiv abrufbar.

Neu erzeugen nach Änderungen:

```
cd backend && php artisan scramble:export --path=../docs/openapi.json
```

## Grundregeln

- **Lesen ist öffentlich**, Schreiben braucht eine Anmeldung, ein aktives Konto und ein geändertes Initialpasswort (sonst `403` mit `code: password_change_required`).
- **Authentifizierung** per Session-Cookie (`POST /api/auth/login`). Jede schreibende Anfrage braucht den Header `X-XSRF-TOKEN` mit dem Wert des Cookies `XSRF-TOKEN` (CSRF-Schutz), sonst `419`.
- Antworten sind JSON. Validierungsfehler: `422` mit `errors: { feld: [meldung] }`, deutsche Meldungen.
- **Unbekannt = `null`**. `0` ist ein echter Wert. Gilt für alle Statistiken, Ratings, Beträge und feste Auswahllisten.

## Endpunkte

| Methode | Pfad | Zweck | Recht |
|---|---|---|---|
| GET | `/api/meta` | feste Auswahllisten mit deutschen Bezeichnungen, Grenzen, Kartenstand, aktueller Benutzer | öffentlich |
| GET | `/api/auth/me` | aktueller Benutzer | öffentlich |
| POST | `/api/auth/login` · `/api/auth/logout` | Anmelden / Abmelden | öffentlich |
| POST | `/api/auth/password` | eigenes Passwort ändern | angemeldet |
| GET | `/api/pins` | kompakte Liste aller Pins für die Karte (mit ETag) | öffentlich |
| GET | `/api/pins/search?q=&kind=&loot[]=&poi[]=&bbox=&author=&egg=&hints=` | IDs passender Pins (gleiche Regeln wie im Browser: ohne `kind` schränken gewählte `poi[]`/`loot[]`/`hints=1` auf das Gewählte ein; `kind=loot` und `loot[]` umfassen auch Orte mit passender Beute); `egg=1` nur Eastereggs, `egg=0` ohne | öffentlich |
| GET | `/api/pins/{id}` | Pin mit Waffen, Fahrzeugen, Codes, Bildern | öffentlich |
| POST / PUT / DELETE | `/api/pins` · `/api/pins/{id}` | Pin anlegen / ändern / löschen | angemeldet; ändern nur Ersteller oder Admin |
| PATCH | `/api/pins/{id}/position` | Pin verschieben | angemeldet; ändern nur Ersteller oder Admin |
| POST | `/api/pins/{id}/images` | Bild hochladen (`multipart/form-data`: `file`, `caption`) | angemeldet; ändern nur Ersteller oder Admin |
| PUT | `/api/pins/{id}/images/order` | Reihenfolge (`ids`) | angemeldet; ändern nur Ersteller oder Admin |
| PATCH / DELETE | `/api/pin-images/{id}` | Beschreibung ändern / Bild löschen | angemeldet; ändern nur Ersteller oder Admin |
| GET | `/api/weapons` · `/api/vehicles` | Übersicht mit Anzahl Fundorte (Waffen zusätzlich `base_stats` des Basismodells, Fahrzeuge `seats` und `storage_slots`), `mods` (Waffen), `finder_ids` (wer einen Fundort eingetragen hat) und `editor_ids` (angelegt/bearbeitet von), Filter `q`, Lookup-IDs, `author` (angelegt oder bearbeitet) | öffentlich |
| GET | `/api/weapons/{id}` · `/api/vehicles/{id}` | Detail inkl. Fundorte; Waffen mit `base` (id, name, stats) und `variants` | öffentlich |
| POST / PUT / DELETE | `/api/weapons…` · `/api/vehicles…` | anlegen / ändern / löschen (Waffen: `mods` als Liste aus barrel, foregrip, light, magazine, suppressor, optic, stock) (`?force=1`, wenn Fundorte zugeordnet sind) | Admin |
| POST / DELETE | `/api/weapons/{id}/image` · `/api/vehicles/{id}/image` | Hauptbild setzen / entfernen | Admin |
| GET | `/api/lookups/{kategorie}` | Werte einer Auswahlliste (`?usage=1` mit Verwendungszahl) | öffentlich |
| POST | `/api/lookups/{kategorie}` | Wert anlegen oder vorhandenen liefern (Groß-/Kleinschreibung egal) | Admin |
| PATCH / DELETE | `/api/lookup-values/{id}` | umbenennen / unbenutzten Wert löschen | Admin |
| POST | `/api/lookup-values/{id}/merge` | in `target_id` zusammenführen | Admin |
| GET / POST / PATCH / DELETE | `/api/users…` | Benutzerverwaltung | Admin |
| GET | `/api/admin/export` | ZIP-Export | Admin |
| POST | `/api/admin/import` | ZIP-Import (`file`, `mode=merge|replace`, `dry_run`) | Admin |
| GET | `/api/admin/texts/export` | alle Texte als JSON (`format: leonida-texte`, Einträge mit `key` „tabelle:id:feld“, `label`, `hash`, `text`) | Admin |
| GET / POST | `/api/admin/texts/proposals` | Korrekturvorschläge auflisten / Korrekturdatei hochladen (`file`) | Admin |
| GET / DELETE | `/api/admin/texts/proposals/{id}` | Vorschlag mit Änderungen (`old`, `new`, `status`: pending, conflict, applied, rejected) / löschen | Admin |
| POST | `/api/admin/texts/proposals/{id}/decide` | Änderungen übernehmen oder verwerfen (`keys[]`, `accept`) | Admin |
| POST | `/api/admin/catalog-import/{weapons|vehicles}` | CSV-Import (`file`, `dry_run`, `overwrite`), siehe [KATALOG-IMPORT.md](KATALOG-IMPORT.md) | Admin |
| GET | `/api/admin/catalog-template/{weapons|vehicles}` | CSV-Vorlage | Admin |
| GET | `/api/trails` | Puzzle (`q`, `author`); mit eigenem Fortschritt (`steps_done`/`steps_total` entlang eines Wegs), `branch_count` und Belohnungsnamen (`rewards`) | öffentlich |
| GET | `/api/trails/{id}` | Puzzle mit Belohnung (`weapons`, `vehicles`, `boosts`: health, stamina, focus), Strangnamen (`branches`) und Schritten (`branch`: null = gemeinsam, 0–3 = Strang A–D) | öffentlich |
| POST / PUT / DELETE | `/api/trails…` | Puzzle anlegen, ändern (`weapon_ids`, `vehicle_ids`; Schritte als Ganzes, `id` behält Fortschritt, `parallel`, `pin_id` nur Hinweise; Verzweigung: `branches` mit 2–4 Namen, Schritte mit `branch`; Reihenfolge gemeinsame Schritte, Strang-Schritte, optional gemeinsame Schritte danach (Zusammenführung); jeder Strang mit mindestens einem Schritt), löschen | angemeldet; ändern nur Ersteller oder Admin |
| PUT | `/api/trails/{id}/steps/{step}/progress` | eigenen Fortschritt setzen (`done`) | angemeldet |
| DELETE | `/api/trails/{id}/progress` | eigenen Fortschritt zurücksetzen | angemeldet |
| POST | `/api/media` | Bild vorab hochladen (`file`), z. B. für Hinweis-Schritte; nie verwendete Bilder löscht `leonida:media-cleanup` nach 24 h | angemeldet |
| | | Hinweis-Schritte (`steps[]` bei POST/PUT `/api/pins`): `text`, `media_id` und/oder `youtube` (Link oder ID; nicht zusammen mit `media_id`). In der Antwort hat jeder Schritt `youtube: { id, start, url }` oder `null`. | |
| POST | `/api/media/video` | Video für einen Hinweis-Schritt (`file`: MP4 mit H.264/AV1/VP9 oder WebM, `poster`: Vorschaubild aus dem Browser, `duration` in s). Antwort wie bei Bildern plus `kind: "video"`, `poster_url`, `duration`; Grenzen in `/api/meta` unter `limits.video_max_mb` / `video_max_seconds` | angemeldet |
| GET | `/api/audit` | letzte 200 Änderungen | angemeldet |

Kategorien der Auswahllisten: `weapon_type`, `fire_mode`, `weapon_brand`, `caliber`, `vehicle_manufacturer`, `vehicle_class`, `vehicle_style`.

## Wertebereiche

| Feld | Erlaubt |
|---|---|
| Waffen- und Fahrzeugwerte (`stats.*`) | 0–10, höchstens eine Nachkommastelle, oder `null` |
| `rating_on_road`, `rating_off_road` | ganze Zahl 0–1000 oder `null` |
| `drugs_value_usd`, `jewelry_value_usd`, `cash_usd` | ganze Zahl ≥ 0 oder `null`; wird geleert, wenn der Loottyp nicht gewählt ist |
| `roaming` | nur Hinweise: `true` = kein fester Ort (dann ohne `x`/`y`; Antwort mit `x`/`y` = null und `roaming: true`) |
| `kind` | `loot` (Standard), `poi` oder `hint`. Orte ohne `loot_types` haben nur `title`, `description`, Bilder und Position; mit `loot_types` (Ort mit Beute) zusätzlich Beträge, `requirements`, `respawn`, Codes und Waffen/Fahrzeuge wie Loot-Pins. Der Status von Orten ist immer `confirmed` |
| `poi_type` | Pflicht bei `kind=poi`: `poi`, `photo`, `ammunation`, `bar`, `gas_station`, `groceries`, `clothing`, `tattoo`, `garage`, `tuning`, `barber`, `pay_and_spray`, `workshop`, `airport`, `harbor`, `military`, `restaurant`, `apartment`, `race`, `bus_stop`, `train_stop`, `fast_food`, `gym`, `electronics`, `pawn_shop`, `shoes`, `liquor`, `hospital`, `bike_tuning`, `jeweler`, `airplane`, `helicopter`, `stunt_jump` |
| `loot_types` | `vehicles`, `weapons`, `drugs`, `jewelry`, `cash` |
| `respawn` | `unknown`, `once`, `recurring` |
| `status` | `unconfirmed`, `confirmed`, `gone` |
| `drivetrain` | `FWD`, `RWD`, `AWD` |
| `security` | `not_specified` (angezeigt als „Ohne“), `basic`, `modern`, `advanced` |
| `tracker` | `none`, `standard`, `advanced`, `military` |
| `access` | `none` („Ohne“), `key`, `keyless` |
| `registrable` | `true`, `false`, `null` |
| `is_legendary` (Waffen) | `true` (legendär/unique), `false`, `null` (unbekannt) |
| `codes[].code` | Text (führende Nullen bleiben erhalten), max. 100 Zeichen |
| `x`, `y` | Spielmeter, −16384 bis 16384 |

## Kompakte Pin-Liste

`GET /api/pins` liefert alle Pins in einem Aufruf, damit Karte und Sidebar ohne weitere Anfragen filtern können:

```json
{ "pins": [ { "id": 1, "k": "loot", "p": null, "t": "Safe im Motel", "x": -2056.0, "y": 1000.0, "l": ["cash", "weapons"], "s": "unconfirmed",
              "d": "Beschreibung", "w": ["Donnies H&L .38"], "v": [], "c": ["Safe 0042"] } ] }
```

Mit `If-None-Match` und dem zuletzt erhaltenen `ETag` antwortet der Server `304`, wenn sich nichts geändert hat.

**Hinweise** (`kind = hint`) haben zusätzlich `place_pin_id` (nur Orts-Pins), `weapon_ids`, `vehicle_ids` und `steps: [{text, media_id}]` (Text oder Bild nötig); in der Antwort `place`, `steps: [{id, text, image}]`. Orte liefern `hints` (Hinweise, die auf sie verweisen). Bei Waffen und Fahrzeugen enthalten `locations` auch Orte, die ein Hinweis zusammen mit dem Eintrag verknüpft, und `puzzles` die Puzzle mit diesem Eintrag als Belohnung. Beim Ändern (`PUT`) bleibt ein Hinweis ein Hinweis und ein Ort, auf den Hinweise verweisen, ein Ort; sonst 422 mit Fehler an `kind`.
