# Entscheidungen

Vollständiges Konzept mit Datenmodell und Oberfläche: Claude-Dokument „Leonida – Analyse, Architektur & Implementierungsplan“ (24.11.2026). Hier stehen die Entscheidungen, die den Code betreffen.

| Datum | Thema | Entscheidung | Grund |
|---|---|---|---|
| 24.11.2026 | Hosting | Hetzner-Webhosting L/XL mit SSH | vorhanden; kein eigener Server nötig |
| 24.11.2026 | Backend | Laravel 12 (PHP 8.3+) statt FastAPI | Webhosting kann weder Docker noch dauerhaft laufende Python-Prozesse |
| 24.11.2026 | Frontend | Vue 3, TypeScript, Vite, Pinia, Leaflet + markercluster | wie gewünscht; lokal gebaut, als statische Dateien ausgeliefert |
| 24.11.2026 | Datenbank | PostgreSQL aus dem Webhosting | Check-Constraints, `pg_trgm` für Suche |
| 24.11.2026 | Docker | nur für lokale Entwicklung und Tests | Webhosting hat kein Docker |
| 24.11.2026 | Karte | Tile-Sets `day` (Standard), `yanis,18`, `yanis,15`, `dupzor,51` mit Overlays | Wunsch; ca. 320 MB, 58.000 Dateien |
| 24.11.2026 | Karte | kein Landmarken-Layer | Wunsch; Landmarken werden nur zur Prüfung des Koordinatensystems genutzt |
| 24.11.2026 | Koordinaten | Pins speichern Spielmeter (x, y) + Kartenversion | Karten-Updates ändern nur die Darstellung |
| 24.11.2026 | Karten-Import | Kopie mit Python statt rsync, Hardlinks für unveränderte Kacheln | läuft ohne Zusatzinstallation auf macOS und Linux |
| 24.11.2026 | Unbekannte Werte | immer `NULL`, nie 0 oder Standardwert | Anforderung Abschnitt 8 |
| 24.11.2026 | Fahrzeug-Sicherheit | „Nicht angegeben“ ist ein echter Spielwert, leer = unbekannt | Rückmeldung BTO |
| 24.11.2026 | Rechte | Editoren dürfen Pins, Waffen und Fahrzeuge löschen; Benutzer und Zusammenführen von Auswahllisten nur Admin | Rückmeldung BTO |
| 24.11.2026 | Geldbeträge | ganze US-Dollar | im Spiel keine Cent-Beträge |
| 24.11.2026 | Pins ohne Loottyp | erlaubt, Filter „Ohne Loottyp“ | nur Titel und Position sind Pflicht |
| 24.11.2026 | Pin-Links | `/pin/<id>` mit fortlaufender Zahl, zusätzlich UUID für Export/Import | kurze Links, stabiler Abgleich |
| 24.11.2026 | Suchmaschinen | `noindex` | öffentlich lesbar, aber privat gedacht |
| 24.11.2026 | Bilder | JPEG/PNG/WebP bis 20 MB, gespeichert als WebP (2560 px, Vorschau 400 px), Metadaten entfernt | Speicher und Datenschutz |
| 24.11.2026 | Design | GTA-VI-Anmutung mit freien Schriften und eigenen Icons | keine geschützten Rockstar-Inhalte |
| 24.11.2026 | „MODS“ im Referenzbild | nicht umgesetzt | nicht in den Anforderungen |
| 24.11.2026 | Projektlizenz | keine Lizenzdatei, alle Rechte vorbehalten | privates Projekt; Drittlizenzen in `NOTICE.md` |
| 24.11.2026 | API und Anmeldung | API unter `/api` im Web-Middleware-Stack: Session-Cookie, CSRF per `X-XSRF-TOKEN` | gleiche Domain wie das Frontend, kein Token im Browser-Speicher |
| 24.11.2026 | Login-Drosselung | Laravel-RateLimiter (Cache-Tabelle) statt eigener Tabelle `login_attempts` | gleiche Wirkung, weniger Code |
| 24.11.2026 | Loottyp-Felder | Felder zu nicht gewählten Loottypen werden beim Speichern geleert (Beträge, Waffen, Fahrzeuge) | Datensatz entspricht immer der Anzeige |
| 24.11.2026 | Pin-Liste | `/api/pins` liefert alle Pins kompakt in einem Aufruf (mit ETag), Suche und Filter laufen im Browser | sofortige Reaktion auch bei tausenden Pins |
| 24.11.2026 | Waffe/Fahrzeug löschen | mit Fundorten nur nach Bestätigung (`?force=1`), Zuordnungen werden entfernt | kein versehentliches Löschen |
| 24.11.2026 | Auswahllisten | eine Tabelle `lookup_values` mit Kategorie; Fremdschlüssel über (id, Kategorie) | keine falsche Liste zuordenbar, zusammenführen in einer Transaktion |
| 24.11.2026 | Export-Format | ZIP mit `data.json` (Format `leonida-export`, Version 1) und Bildern; Abgleich über UUIDs | unabhängig von Datenbank und IDs |
| 24.11.2026 | Schriften und Icons | Inter, Barlow Condensed (OFL), Lucide (ISC), lokal ausgeliefert | keine externen Abrufe, einheitliche Symbole |
| 24.11.2026 | API-Dokumentation | automatisch aus dem Code (Scramble), `/docs/api` nur angemeldet, Export nach `docs/openapi.json` | bleibt aktuell |
| 25.11.2026 | Server-Layout | Code, `.env` und Backups im Home; nur `index.php`, Frontend, Bilder und Kacheln im Document Root `public_html/<domain>/leonida` | Hetzner-Webserver darf `/usr/home` nicht betreten; Zugangsdaten liegen damit sicher außerhalb des Webs |
| 25.11.2026 | Orte (POIs) | eigene Pin-Art mit genau einer Kategorie, ohne Loot, Codes und Status; feste Kategorienliste im Code (Enum + Farben/Symbole im Frontend) | Wunsch BTO; serverseitig prüfbar, neue Kategorie = eine Zeile |
| 25.11.2026 | POI-Symbole | Lucide-Symbole statt Spiel-Icons | Spiel-Icons sind geschützt; einheitlich mit dem Rest |
| 25.11.2026 | POI-Import | einmaliger Import der markierten gtadb.org-Landmarken (CC BY 4.0) mit fester UUID je Landmarke | schneller Grundbestand, wiederholbar ohne Dubletten |
| 25.11.2026 | Karte | Nur noch die Satellitenkarte `day`, Community-Karten und Ebenen-Auswahl entfernt | Wunsch BTO; Satellit reicht, ca. 90 MB statt 320 MB |
| 25.11.2026 | Legendäre Waffen | Feld `is_legendary` mit Ja/Nein/unbekannt, Anzeige als gelber Stern | Wunsch BTO; Stern statt Pistole, weil die Pistole schon Ammu-Nation kennzeichnet |
| 25.11.2026 | Ammu-Nation-Symbol | eigene Pistole im Lucide-Stil statt Zielscheibe | Wunsch BTO; Lucide hat kein Waffen-Symbol |
| 25.11.2026 | Datenquelle Katalog | NiaDB (meowdb.com/gta6) statt GTABase | NiaDB erlaubt die Weiterverwendung mit Quellenlink ausdrücklich, auch für KI-Werkzeuge; GTABase untersagt das Auslesen in seinen Nutzungsbedingungen |
| 25.11.2026 | Katalog-Import | CSV mit festen Spaltennamen, Abgleich über den Namen, vorhandene Werte nur mit „Überschreiben“ ersetzen | eigene Pflege hat Vorrang; wiederholbar; auch für eigene Tabellen aus Excel/Numbers nutzbar |
| 25.11.2026 | Legendär aus NiaDB | „ja“, wenn die Beschreibung unique, gold-icon oder „variant of“ nennt; Basismodelle („is its unique variant“) bleiben unbekannt | Ableitung nur aus dem Text; nie „nein“ ohne Beleg |
| 25.11.2026 | Spuren | eigene Tabelle `trails` mit geordneten `trail_steps` (Nummer + Reihenfolge, Pin optional); parallel = gleiche Nummer; keine Verzweigungen | Wunsch BTO; Verzweigungen bisher nicht nötig, Modell bleibt einfach |
| 25.11.2026 | Hinweis-Pins | dritte Pin-Art `hint` mit Name, Beschreibung, Bildern und Codes | Zwischenstationen sollen die Karte nicht mit Loot vermischen und ausblendbar sein |
| 25.11.2026 | Fortschritt | pro Person und Schritt (`trail_step_progress`), nicht im Export | persönlich; Schritte behalten beim Bearbeiten über ihre ID den Fortschritt |
| 25.11.2026 | „Nur meine“ | Filter über `created_by`, im Browser (Pins, Katalog, Spuren) und per `author` in der API | auch für spätere weitere Bearbeiter |
| 25.11.2026 | Rechte (ersetzt „Editoren löschen alles“) | Bearbeiter ändern/löschen nur Selbstangelegtes; Katalog und Auswahllisten nur Admin; Einträge ohne Ersteller nur Admin | Wunsch BTO: niemand außer BTO darf fremde Einträge anfassen |
| 25.11.2026 | Pins aus der Spur setzen | Entwurf der Spur im Browser halten, Karte mit Fadenkreuz, danach zurück in den Editor | kein Kartenwechsel im Dialog nötig, gleiche Bedienung wie „Neuer Pin“ |
| 25.11.2026 | gtadb-Orte ausblendbar | Feld `pins.source`, Filter standardmäßig aus | Wunsch BTO; eigene Einträge stehen im Vordergrund |
| 25.11.2026 | Ersteller-Filter | Auswahl Alle/Meine/Benutzer statt Häkchen; Benutzernamen nur für Angemeldete | mehrere Bearbeiter möglich, Namen nicht öffentlich |
| 25.11.2026 | Backup ohne pg_dump | PHP-Sicherung als JSON-Zeilen (gzip) mit eigenem Restore, pg_dump nur wenn die Version passt | Hetzner: pg_dump 15 gegen Server 17; kein eigenes Binary installierbar |
| 26.11.2026 | Easteregg | Kennzeichen `is_easteregg` an jedem Pin statt eigener Art; Symbol hat Vorrang vor der Art | Eastereggs können Fahrzeug, Ort oder Hinweis sein und behalten deren Felder |
| 26.11.2026 | Pin-Details | zentrierter Dialog statt Seitenleiste, ein durchgehend scrollbarer Inhalt | Wunsch BTO: gleiche Größe wie der Bearbeiten-Dialog, alles auf einer Seite |
| 26.11.2026 | „Spuren“ → „Puzzle“ | nur Oberfläche und Adressen umbenannt, API und Tabellen heißen weiter `trails` | Wunsch BTO; kein Umbau der Datenbank nötig, alte Links leiten weiter |
| 26.11.2026 | Puzzle-Belohnung | am Puzzle als Ganzes (Waffen, Fahrzeuge) | Wunsch BTO |
| 26.11.2026 | Puzzle-Schritte nur Hinweise | Schritte mit anderen Pins verlieren die Verknüpfung, der Schritt bleibt | Wunsch BTO; Ort und Belohnung kommen jetzt über Hinweis bzw. Puzzle |
| 26.11.2026 | Fundort über Hinweis | berechnet (Loot-Pins ∪ Orte von Hinweisen mit demselben Eintrag), nicht gespeichert | bleibt automatisch richtig, wenn Hinweise geändert werden |
| 26.11.2026 | Hinweis-Schritte | eigene Tabelle `pin_steps` (Text und/oder Bild) statt Galerie | Wunsch BTO: durchscrollbare Anleitung statt Galerie |
| 26.11.2026 | Testumgebung mit Server-Daten | neueste Sicherung in `data/server-backup`, Einspielen beim Docker-Start nur bei neuer Datei, ältere Sicherungen über ihren Migrationsstand | echter Datenstand zum Testen, prüft Restore und Migrationen nebenbei |
| 26.11.2026 | Startdatei im Webverzeichnis | löst `current` per `realpath` auf, statt den Symlink-Pfad zu verwenden | OPcache (`revalidate_path=0`) lieferte sonst nach Deploys Skripte der alten Release (fehlende Route `/api/media`) |
| 26.11.2026 | Fahrzeug-Sicherheit „Ohne“ | Spielwert `not_specified` heißt in der Oberfläche „Ohne“; Zugang bekommt „Ohne“ (`none`) | Wunsch BTO |
| 26.11.2026 | Ammu-Nation-Sortiment | Waffen je Laden am Ammu-Nation-Pin (gleiche Verknüpfung wie bei Loot), der Laden zählt als Fundort | Wunsch BTO: Läden können unterschiedliches Sortiment haben |
| 26.11.2026 | Standardfarbe der Orte | Rosé `#f2ceca` mit schwarzem Symbol statt Grau | Wunsch BTO: wie die Kartensymbole im Spiel, auf der Karte besser sichtbar |
| 26.11.2026 | Filter unter „Alles“ | Auswahl von Kategorien/Loottypen schränkt auf das Gewählte ein (Loot ohne gewählten Loottyp und Orte ohne gewählte Kategorie fallen weg) | Rückmeldung BTO: Auswahl „Ammu-Nation“ soll nur Läden zeigen |
| 26.11.2026 | „Meine“ im Katalog | angelegt, zuletzt geändert oder im Änderungsprotokoll als Bearbeiter | Wunsch BTO; das Protokoll hält auch ältere Bearbeitungen fest |
| 26.11.2026 | Aktives Puzzle auf der Karte | nur Hinweise des Puzzles und ihre Orte, Filter ruhen solange | Wunsch BTO: übersichtlicher unterwegs |
| 27.11.2026 | Ortsnamen | eigene Text-Ebene (Leaflet-Pane unter den Pins) mit Namen und Lage nach dem offiziellen Poster statt Bild-Overlay; Sichtbarkeit je Art und Zoom, Überdeckung nach Vorrang | Wunsch BTO; Text bleibt bei jedem Zoom scharf, Pins bleiben klickbar, kein Kartenbild übernommen |
| 27.11.2026 | Kartenschärfung | Real-ESRGAN x4plus (allgemeines Modell) statt Modell für Grafiken oder Vektorisierung; neue Version mit Hardlinks, Stufen 7 und 8 | Test: Modell für Grafiken zeichnet erfundene schwarze Umrisse; Vektorisierung bräuchte MapLibre-Umbau und bringt keine zusätzlichen Details. Rechnet auf dem Mac (MPS), hier wären es > 50 h |
| 27.11.2026 | Ebenen-Menü | Ortsnamen und KI-Stufen in einem Menü an der Karte statt in der Seitenleiste; KI-Stufen standardmäßig an, abschaltbar | Wunsch BTO; Kartendarstellung gehört zur Karte, Seitenleiste bleibt für Pin-Filter |
| 27.11.2026 | Ammu-Nation: exklusive Waffen | Feld heißt „Exklusive Waffen“ statt „Waffensortiment“; erfasst werden nur Waffen, die es ausschließlich in diesem Laden gibt | Wunsch BTO: das Standardsortiment jedes Ladens zu pflegen bringt nichts |
| 27.11.2026 | Eastereggs im Filter | normaler Filter-Chip „nur Eastereggs“ statt eigenem Auswahlfeld; Ausblenden entfällt, Ei-Symbol bleibt | Wunsch BTO: dass etwas ein Easteregg ist, verrät noch nicht, was es ist |
| 02.12.2026 | gtadb-Orte entfernt | Migration löscht unveränderte übernommene Orte; bearbeitete oder verknüpfte bleiben als eigene Orte (`source` leer); Import-Befehl entfällt | Wunsch BTO: werden nicht gebraucht; nichts Eingepflegtes geht verloren |
| 02.12.2026 | Hinweise im Filter | Chip „Hinweise“ in der Reihe der Loottypen statt eigenem Schalter, gleiche Regel wie die übrigen Chips | Wunsch BTO: ein Filterprinzip für alles |
| 02.12.2026 | Eigene Ort-Symbole | Bilder von BTO (WebP, 64 px) als 30-px-Marker ohne Rahmen; acht neue Kategorien | Wunsch BTO; 64 px reicht für Retina bei 30 px Anzeige |
| 02.12.2026 | Loot-Symbole | Pistole, Pille und $ statt Fadenkreuz, Blatt und Geldschein; Pistole als eigene gefüllte Form | Wunsch BTO: Fadenkreuz wirkte wie ein Attentatsziel; Lucide hat keine Waffen-Symbole |
| 02.12.2026 | Puzzle-Verzweigung | eine Verzweigung nach den gemeinsamen Schritten in 2–4 benannte Stränge (`trails.branches`, `trail_steps.branch`), kein Zusammenführen, keine Verschachtelung; Nummern mit Strangbuchstaben (A4), Fortschritt entlang eines Wegs | Wunsch BTO: Entscheidungen mit mehreren Enden, bewusst nicht beliebig verschachtelbar |
| 04.12.2026 | Orte mit Beute | Orte dürfen Loottypen mit Beträgen, Voraussetzungen, Respawn und Codes haben (gleiche Felder wie Loot-Pins, kein Status); Marker: Ort-Symbol im Ring der Loot-Farben; Filter zählen sie unter Loot mit | Wunsch BTO: Laden und Beute sind oft derselbe Ort, ohne doppelte Pins |
| 04.12.2026 | Lagerplätze | `vehicles.storage_slots` (0–100) wie Sitzplätze; Kachel zeigt On-/Offroad-Rating als Zahl mit Straßen-/Berg-Symbol sowie Sitz- und Lagerplätze in der Fußzeile (seit v1.8.2; Handling-Balken entfallen) | Wunsch BTO |
| 04.12.2026 | Handy-Ansicht | „+ Neu“ im Hauptmenü statt Plus-Button; Navigation ab 860 px hinter ☰; Liste als Bottom Sheet mit Griff; am Handy Steuerung oben rechts, Logo oben links, keine Zoom-Knöpfe; Safe-Area-Abstände, `-webkit-text-size-adjust`, 16-px-Eingabefelder, `mix-blend-mode: plus-lighter` gegen Kachelfugen | Rückmeldung BTO mit iPhone-Screenshots (Firefox, Safari): überlappende Elemente, Querscrollen, verdecktes Logo |
| 04.12.2026 | Basismodell bei Waffen | `weapons.base_weapon_id` (FK, `ON DELETE SET NULL`, keine Selbst-/Kreisreferenz); Detail zeigt Basiswerte als Striche wie im Spiel plus Abweichung; Export über `base_weapon_uuid` | Wunsch BTO: legendäre Waffen sind Modifikationen mit anderen Werten |
| 05.12.2026 | Hinweise ohne festen Ort | `pins.x/y` dürfen leer sein, nur bei Hinweisen (CHECK); kein eigenes Flag, `roaming` = ohne Koordinaten; kein Marker, zählen in jedem Kartenausschnitt, Puzzle-Linie überspringt sie | Wunsch BTO: zufällige Ereignisse (QR-Plakate, NPCs); Variante A ohne Gebiet/Sichtungen |
| 05.12.2026 | Textkorrektur mit Freigabe | eigener Text-Export (Schlüssel tabelle:id:feld, sha1 des Exporttexts) und Vorschläge in `text_proposals`; Übernahme nur, wenn der Text noch dem Exportstand entspricht (sonst Konflikt); wortweiser Vergleich im Browser | ZIP-Import ersetzt ganze Einträge und würde zwischenzeitliche Änderungen überschreiben |
| 05.12.2026 | Stränge zusammenführen | keine Schemaänderung: gemeinsame Schritte (`branch` null) nach Strang-Schritten bilden die Zusammenführung; Nummern danach ab dem längsten Strang; danach keine weitere Verzweigung | Wunsch BTO: nach Entscheidung A/B gibt es wieder Gemeinsames; bewusst nur eine Verzweigung und eine Zusammenführung |
| 06.12.2026 | Werte-Boosts und Strangnummern | `trails.boosts` (health, stamina, focus) ohne Betrag; Verzweigung hat eine eigene Nummer, Stränge zählen ab 1 (A1), Zusammenführung = Verzweigungsnummer + 1; Nummerierung zentral in `Trail::positions` (Frontend gespiegelt), Migration nummeriert bestehende Puzzle um | Wunsch BTO nach Test der Zusammenführung: lange Stränge sollen die Nummer danach nicht hochtreiben |
| 06.12.2026 | Waffen-Mods und Fundort-Filter | `weapons.mods` (jsonb, nur Kategorien, feste Reihenfolge Lauf → Schaft, keine einzelnen Mod-Teile); Fundort-Filter clientseitig über `finder_ids` = Ersteller der Pins mit dieser Waffe/diesem Fahrzeug (Hinweise nur mit Ort), Standard Gast „Mit Fundort“, angemeldet „Von mir gefunden“ | Wunsch BTO: Unique-Waffen haben feste Mods; Katalog soll standardmäßig nur Gefundenes zeigen |
| 11.12.2026 | Alte Kartenversionen aufräumen | `scripts/map-prune.sh`, von `map-upload.sh` nach dem Umschalten mit Rückfrage aufgerufen; behält aktive Version plus neueste weitere (Server 2, lokal 3, Sortierung nach Ordnername = Datum); löscht nie ohne `current`, nur Ordnernamen aus `[A-Za-z0-9._-]` | Versionen sammelten sich an; Dateianzahl-Grenze bei Hetzner (≈1 Mio.), Rückweg zur vorherigen Version soll bleiben |
| 11.12.2026 | `map-import.sh` aktiviert standardmäßig | Import schaltet lokal um, Upload lädt die lokal aktive (getestete) Version; Upload warnt bei neuerer inaktiver Version, Docker-Start gibt nur einen Hinweis (aktiviert nicht selbst, damit ein bewusstes Zurückschalten nicht bei jedem Start überschrieben wird) | Importe vom 30.11. und 11.12. lagen unbemerkt inaktiv, Server zeigte weiter die Karte vom 24.11. |
| 16.12.2026 | Videos in Hinweis-Schritten | nur Hinweis-Schritte; Video unverändert gespeichert (kein ffmpeg auf dem Webhosting), deshalb nur MP4 mit H.264/AV1/VP9 und WebM; Codec und Länge aus dem MP4-Kopf (`Mp4Info`), Vorschaubild erzeugt der Browser; normale Wiedergabe mit Steuerleiste, `preload="none"` | Wunsch BTO; HEVC/.mov spielt Chrome/Firefox nicht zuverlässig ab, Umwandeln im Browser (ffmpeg.wasm) wäre zu schwer |
| 17.12.2026 | YouTube-Link als dritte Option in Hinweis-Schritten | Uploads bleiben primär (20 MB, `scripts/video-shrink.sh` zum Verkleinern); für größere Videos YouTube-Link, gespeichert nur ID und Startzeit; Einbettung erst nach Klick über youtube-nocookie.com, CSP `frame-src` nur dafür | 200 MB Upload hätte jeden Aufruf die volle Datei laden lassen (kein Umwandeln auf dem Server); YouTube liefert passende Qualität, Datenschutz über Klick-zum-Laden |
| 26.12.2026 | Ort-Kategorien Flugzeug, Hubschrauber, Stuntsprung | eigene 64-px-Icons im Stil der vorhandenen (Stuntsprung als Quarterpipe wie im Spiel); Fahrzeuge als feste Fundorte für Flugzeuge/Hubschrauber, Stuntsprünge als Sammelziel | Wunsch BTO; Symbole vorab als Vorschau abgestimmt |
| 26.12.2026 | Hinweis beim Ziehen ohne Datei | Bildfeld, Galerie und Hinweis-Schritte melden, wenn der Drop keine Datei enthält; meldet der Browser „Files“ ohne Inhalt, Hinweis auf fehlende macOS-Freigabe (externes Laufwerk), sonst auf Link/Text statt Datei | Upload von externem Laufwerk in Firefox scheiterte still |
| 26.12.2026 | Landmarken-Vergleich startet bei den unveränderten Punkten | Ausgleich beginnt mit den Punkten, die ohne Umrechnung innerhalb von 5 m liegen, sofern das die Mehrheit ist; Ausreißer werden gegen alle Punkte neu bestimmt | Fehlalarm beim gtadb-Stand vom 23.12.: wenige um Kilometer verschobene Landmarken verzerrten den ersten Ausgleich |
