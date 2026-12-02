# Quellen und Lizenzen

## Kartenkacheln – gtadb.org

- Quelle: https://github.com/rolux/gtadb.org (Karte: https://map.gtadb.org)
- Lizenz der Daten und Kacheln: Creative Commons Attribution 4.0 International (CC BY 4.0), https://creativecommons.org/licenses/by/4.0/
- Copyright (C) 2025-2026 GTADB.ORG and contributors
- Namensnennung in Leonida: „GTA VI Map Tiles (CC BY 4.0) — https://map.gtadb.org“ und „gtadb.org and all contributors“, unten rechts auf der Karte und auf der Seite „Quellen & Lizenzen“.
- Genutztes Tile-Set: `day` (Satellitenkarte).
- Änderungen durch Leonida: Die Kacheln der Stufen 0–6 werden unverändert übernommen. Hinzugefügt wird eine `manifest.json` mit Kachelbereichen und Prüfsummen. Optional werden die Stufen 7 und 8 per KI aus Stufe 6 hochgerechnet (siehe „Kartenschärfung“); diese Kacheln sind eine Bearbeitung und werden auf der Karte gekennzeichnet. Die Zuordnung der Kachelbereiche stammt aus `maps/maps.js` von gtadb.org (Code unter MIT-Lizenz, Copyright (C) 2025-2026 GTADB.ORG); Leonida übernimmt daraus nur die Umrechnungsformel, keinen Code.
- Die Lizenzdatei von gtadb.org (`LICENSE-DATA`) liegt jeder importierten Kartenversion bei.

## Orte (POIs) – gtadb.org-Landmarken (bis v1.6.0)

Bis Version 1.6.0 waren Orte aus `map/data/6/landmarks.json` von gtadb.org übernommen (CC BY 4.0, „GTA VI Landmarks Data (CC BY 4.0) — https://map.gtadb.org“). Seit Version 1.7.0 sind sie entfernt. Orte, die danach von Hand bearbeitet oder mit Hinweisen verknüpft waren, blieben als eigene Einträge erhalten; ihre Position und ihr Name können auf diese Daten zurückgehen.

## Waffen- und Fahrzeugdaten – NiaDB

Ein Grundbestand an Waffen und Fahrzeugen (Namen, Typ/Klasse, Hersteller, Werte, Ratings, Beschreibungen) stammt aus NiaMeowDB, https://meowdb.com/gta6/ (abgerufen am 25.11.2026). NiaDB erlaubt die Weiterverwendung der Daten mit Quellenlink („Data from NiaDB“); Bilder gehören ihren Urhebern und wurden nicht übernommen.

- Die Daten selbst sind nicht Teil dieses Repositorys. Lokal liegen sie unter `data/imports/niadb/` (Rohdaten in `raw/`, umgewandelt mit `scripts/niadb_convert.py`).
- Jeder übernommene Eintrag trägt `source_name = NiaDB` und `source_url` mit der Seite, von der seine Daten stammen; die Karte zeigt „Daten von NiaDB“ mit Link.
- Änderungen durch Leonida: Typ- und Klassennamen ins Deutsche übertragen, Sammel- und Platzhaltereinträge weggelassen, „legendär“ aus der Beschreibung abgeleitet.

## Kartenschärfung (optional)

Die zusätzlichen Zoomstufen 7 und 8 können mit `scripts/map-upscale.sh` aus den gtadb-Kacheln der Stufe 6 hochgerechnet werden. Verwendet wird das Modell Real-ESRGAN x4plus (Xintao Wang u. a., BSD-3-Clause, https://github.com/xinntao/Real-ESRGAN) über die Bibliothek spandrel (MIT) und PyTorch (BSD-3-Clause). Die so erzeugten Kacheln sind eine Bearbeitung der CC-BY-4.0-Kacheln von gtadb.org und werden auf der Karte als „KI-hochgerechnet“ gekennzeichnet.

## Ortsnamen

Die Ortsnamen-Ebene der Karte (Regionen, Städte, Stadtteile, Inseln, Gewässer, Wahrzeichen) folgt der offiziellen Leonida-Karte von Rockstar Games (Poster zum Ausdrucken). Übernommen sind nur Namen und Lage der Beschriftungen (`frontend/src/map/placeLabels.ts`), nicht das Kartenbild.

## BTO-Logo

Das Logo unten rechts auf der Karte (`frontend/public/brand/bto-logo.webp`) gehört BTO und ist von der MIT-Lizenz ausgenommen. Wer Leonida für eine eigene Instanz nutzt, ersetzt oder entfernt es bitte.

## Grand Theft Auto VI

Grand Theft Auto VI, Leonida und zugehörige Namen sind Marken von Take-Two Interactive bzw. Rockstar Games. Leonida ist ein Fanprojekt ohne Verbindung zu diesen Unternehmen und verwendet keine Logos, Schriften oder Grafiken aus dem Spiel.

## Bibliotheken

| Bibliothek | Lizenz |
|---|---|
| Laravel, Intervention Image, Scramble | MIT |
| Vue, Vue Router, Pinia, Vite | MIT |
| Leaflet, Leaflet.markercluster | BSD-2-Clause, MIT |
| Lucide Icons (auch die Marker-Symbole) | ISC |
| Inter, Barlow Condensed (über Fontsource) | SIL Open Font License 1.1 |

Vollständige Lizenztexte liegen in `backend/vendor` bzw. `frontend/node_modules` der jeweiligen Pakete.
