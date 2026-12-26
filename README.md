# Leonida

Interaktive Karte für GTA VI mit eigener Loot-, Waffen- und Fahrzeugdatenbank. Fanprojekt ohne Verbindung zu Rockstar Games; die Instanz des Autors läuft unter https://leonida.derbto.de. Lizenz: MIT (Code), Daten Dritter siehe [NOTICE.md](NOTICE.md).

Aktuelle Version: **1.16.1**. Änderungen stehen in [CHANGELOG.md](CHANGELOG.md), Entscheidungen in [docs/ENTSCHEIDUNGEN.md](docs/ENTSCHEIDUNGEN.md).

## Funktionen

- Vollbild-Karte von Leonida (Kacheln von [gtadb.org](https://map.gtadb.org), lokal gehostet) mit zoomabhängigen Ortsnamen nach der offiziellen Karte
- Drei Pin-Arten: **Loot-Fundorte**, **Orte (POIs)** in 22 Kategorien (Orte auch mit Beute) und **Hinweise** (Zwischenstationen mit Codes); jeder Pin kann zusätzlich **Easteregg** sein (eigenes Ei-Symbol)
- Eigene Symbole für Orte wie Ammu-Nation, Tankstelle, Restaurant oder Krankenhaus
- Puzzle mit Belohnung, auf Wunsch mit Verzweigung in bis zu vier Stränge und Zusammenführung
- **Puzzle**: Hinweise in fester Reihenfolge bis zur Belohnung (Waffen, Fahrzeuge), parallele Schritte, Anzeige mit Linie auf der Karte, Spoiler-Schutz, Fortschritt pro Person
- **Hinweise** mit verknüpftem Ort, Fahrzeugen und Waffen (der Ort wird dort automatisch Fundort) und Schritt-für-Schritt-Anleitung aus Text und Bildern; Hinweise ohne festen Ort für zufällige Ereignisse
- Pins mit Loottypen (Fahrzeuge, Waffen, Drogen, Schmuck, Geld), Beträgen, Codes, Bildergalerie, Status und Respawn
- Farbige Marker je Loottyp, kombinierter Ring bei mehreren Typen, Clustering beim Herauszoomen
- Sidebar mit Suche, Loottyp- und Kategorie-Filtern, Ersteller-Filter, Trefferzahl und Liste, optional nur im Kartenausschnitt
- Waffen- und Fahrzeugkatalog mit Werten als Balken, Fahrzeug-Ratings, legendären Waffen mit Basismodell, Fundorten und Direktlinks; Grundbestand aus NiaDB, CSV-Import
- Anlegen per Rechtsklick auf die Karte oder über „+ Neu“ im Menü (Fadenkreuz), Verschieben per Ziehen; eigene Handy-Ansicht
- Bilder per Datei, Drag-and-drop oder direkt aus der Zwischenablage; Sortieren, Beschreibungen, Lightbox
- Öffentlich lesbar; Bearbeiten nur nach Anmeldung. **Administratoren** dürfen alles, **Bearbeiter** legen Pins und Puzzle an und ändern nur ihre eigenen; den Katalog pflegt nur der Administrator
- Export und Import aller Daten als ZIP, nächtliches Datenbank-Backup mit Wiederherstellung, Installationsprüfung `leonida:check`; Textkorrektur mit Freigabe (alt/neu)

## Technik

| Teil | Technik |
|---|---|
| Frontend | Vue 3, TypeScript, Vite, Pinia, Leaflet + Leaflet.markercluster |
| Backend | Laravel 12, PHP 8.3+ |
| Datenbank | PostgreSQL (Hetzner-Webhosting) |
| Betrieb | Hetzner-Webhosting L/XL, Deployment per SSH |
| Entwicklung | Docker Compose oder lokales PHP + PostgreSQL |

## Verzeichnisse

| Pfad | Inhalt |
|---|---|
| `backend/` | Laravel-Anwendung: API, Datenbank-Migrationen, Tests |
| `frontend/` | Vue-Anwendung |
| `scripts/` | `map-import.sh`, `map-upload.sh`, `map-prune.sh`, `video-shrink.sh`, `deploy.sh`, `backup-pull.sh`, `server-check.php`, `e2e-server.sh`, `niadb_convert.py` |
| `imports/` | Katalogdaten zum Import (NiaDB) |
| `docs/` | Anleitungen, API-Beschreibung, Entscheidungen |
| `docker/`, `docker-compose.yml` | lokale Entwicklungsumgebung |
| `data/` | lokale Kartendaten, nicht in Git |

## Anleitungen

- [Bedienung für Bearbeiter](docs/ANLEITUNG.md)
- [Installation auf dem Hetzner-Webhosting](docs/INSTALLATION.md)
- [Lokale Entwicklung und Tests](docs/ENTWICKLUNG.md)
- [Backup und Wiederherstellung](docs/BACKUP.md)
- [Kartengrundlage aktualisieren](docs/KARTE-AKTUALISIEREN.md)
- [Waffen und Fahrzeuge per CSV importieren](docs/KATALOG-IMPORT.md)
- [API](docs/API.md)

## Schnellstart lokal

```
scripts/map-import.sh   # Kartenkacheln holen (ca. 90 MB)
docker compose up                  # http://localhost:5173, Anmeldung BTO / entwicklung-123
```

## Quellen und Lizenzen

Die Kartenkacheln stammen von gtadb.org (CC BY 4.0), der Waffen- und Fahrzeug-Grundbestand von NiaDB (mit Quellenlink je Eintrag). Alle Hinweise: [NOTICE.md](NOTICE.md).

## Mitmachen

Fehler, Ideen und Pull Requests sind willkommen, siehe [CONTRIBUTING.md](CONTRIBUTING.md). Sicherheitslücken bitte privat melden, siehe [SECURITY.md](SECURITY.md).
