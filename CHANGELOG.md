# Änderungsprotokoll

## v1.16.1 – Kartenimport: kein Fehlalarm bei vielen Landmarken-Korrekturen (26.12.2026)

- `scripts/map-import.sh` meldete beim gtadb-Stand vom 23.12. fälschlich „Koordinatensystem geändert“ (15 m), obwohl die Kacheln bis auf eine gleich waren und 80 % der Landmarken unverändert. Ursache: Einige Landmarken wurden in der Community um Kilometer verschoben; der erste Ausgleich über alle Punkte wurde dadurch so schief, dass die unveränderten Punkte als Ausreißer wegfielen. Die Prüfung geht jetzt von den Punkten aus, die ohne Umrechnung passen, wenn das die Mehrheit ist. Für den 23.12. ergibt sich damit „unverändert“ (0,5 m). Eine echte Verschiebung aller Punkte wird weiter erkannt (Test).

## v1.16.0 – Flugzeuge, Hubschrauber, Stuntsprünge (26.12.2026)

- Neue Ort-Kategorien **Flugzeug**, **Hubschrauber** und **Stuntsprung**, jeweils mit eigenem Icon im Stil der übrigen Kartensymbole (Stuntsprung als Quarterpipe wie im Spiel). In der Filterliste stehen Flugzeug und Hubschrauber beim Flughafen, Stuntsprung nach Rennen. Neue Migration (erweitert die erlaubten Kategorien).
- Hinweis beim Hineinziehen ohne Datei (Bildfeld, Bildergalerie, Hinweis-Schritte): Statt dass nichts passiert, erklärt eine Meldung, dass dem Browser vermutlich die macOS-Freigabe für das Laufwerk fehlt (z. B. externe Festplatte), bzw. dass nur ein Link oder Text statt einer Datei gezogen wurde.

## v1.15.1 – Video-Upload robuster, YouTube-Links, Video-Verkleinerer (17.12.2026)

- Video-Upload in Hinweis-Schritten zuverlässiger: Das Vorschaubild entsteht jetzt auch in Safari (Video kurz unsichtbar im Dokument, alle Schritte mit Zeitlimit statt hängen zu bleiben; notfalls ein schlichtes Ersatzbild). Beim Ziehen mehrerer Dateien (z. B. Video plus Vorschaubild aus Fotos) wird das Video genommen.
- Upload zeigt den Fortschritt in Prozent; im Editor ist das Video gleich abspielbar statt nur als Standbild zu sehen.
- Neu: YouTube-Link als dritte Option pro Schritt (für Videos über 20 MB, nicht gelistet reicht, Startzeit `?t=` wird übernommen). Auf der Seite erst ein Platzhalter, YouTube lädt erst nach Klick über youtube-nocookie.com. Neue Migration (`pin_steps.youtube_id`, `youtube_start`).
- Neues Skript `scripts/video-shrink.sh` (Mac, braucht ffmpeg): wandelt Videos in H.264-MP4 um, höchstens 1080p/30 fps, optional Ausschnitt.

## v1.15.0 – Videos in Hinweis-Schritten (16.12.2026)

- Hinweis-Schritte können statt eines Bildes ein kurzes Video haben: auswählen, hineinziehen oder einfügen wie ein Bild. Erlaubt sind MP4 (H.264) und WebM bis 20 MB und 2 Minuten (`LEONIDA_VIDEO_MAX_MB`, `LEONIDA_VIDEO_MAX_SECONDS`). Wiedergabe direkt im Schritt mit normaler Steuerleiste; geladen wird erst beim Abspielen.
- Der Browser prüft vorher, ob er das Video abspielen kann, und erzeugt das Vorschaubild. Der Server prüft Format, Codec und Länge selbst noch einmal (MP4-Kopf) und lehnt z. B. iPhone-Videos (.mov/HEVC) mit Hinweis auf „Maximale Kompatibilität“ ab.
- Export/Import und das Aufräumen unbenutzter Dateien berücksichtigen Videos samt Vorschaubild. Neue Migration (`media`: Art, Vorschaubild, Länge).

## v1.14.4 – Kartenimport aktiviert die neue Version (11.12.2026)

- `scripts/map-import.sh` schaltet die neue Kartenversion jetzt standardmäßig lokal um (vorher nur mit `--activate`). Ablauf damit: importieren → im Docker-Test ansehen → `map-upload.sh` lädt genau diese Version hoch und aktiviert sie auf dem Server. `--no-activate` legt eine Version nur an; `--activate` wird weiter angenommen.
- `map-upload.sh` warnt und fragt nach, wenn lokal eine neuere Version liegt, die nicht aktiv ist (sonst würde still die ältere hochgeladen).
- Beim Start des Docker-Containers steht ein Hinweis im Log, wenn eine neuere Kartenversion bereit, aber nicht aktiv ist.

## v1.14.3 – Alte Kartenversionen aufräumen (11.12.2026)

- Neues Skript `scripts/map-prune.sh`: löscht alte Kartenversionen auf dem Server (`--server`) oder lokal. Die aktive Version bleibt immer; auf dem Server bleibt zusätzlich die vorherige (zum Zurückschalten), lokal zwei weitere. Mit `--dry-run` nur anzeigen, `--keep N` für eine andere Anzahl, vor dem Löschen kommt eine Rückfrage.
- `map-upload.sh` ruft das nach dem Umschalten automatisch auf (Server und lokal, jeweils mit Rückfrage); `--no-prune` lässt es aus. Wichtig wegen der Dateianzahl-Grenze des Webhostings.
- `docs/INSTALLATION.md`: neuer Abschnitt „Aufräumen“, was sich von selbst erledigt (Releases, Sicherungen, unbenutzte Bilder, Logs) und was nicht.

## v1.14.2 – Tracker „Ohne“ (10.12.2026)

- Fahrzeuge: Beim Tracker heißt „Nicht vorhanden“ jetzt **„Ohne“**, wie bei Sicherheit und Zugang. Gespeichert ist weiterhin derselbe Wert, an den Daten ändert sich nichts. Der CSV-Import versteht beide Bezeichnungen.

## v1.14.1 – Neuer Pin trotz Filter sichtbar (08.12.2026)

- Wer einen neuen Pin, Ort oder Hinweis anlegt, während ein Filter oder eine Suche aktiv ist, sah ihn danach weder auf der Karte noch in der Liste. Jetzt werden beim Anlegen alle Filter und die Suche zurückgesetzt (ebenso eine auf der Karte gezeigte Puzzle-Ansicht); die Meldung sagt dann „Filter zurückgesetzt, damit er zu sehen ist“. Beim Bearbeiten bleibt alles, wie es ist. „Nur im Kartenausschnitt“ bleibt ebenfalls, der neue Pin liegt ja im Ausschnitt.

## v1.14.0 – Waffen-Mods, Fundort-Filter, erledigte Verzweigung (06.12.2026)

- **Waffen-Mods:** Pro Waffe lässt sich festhalten, welche Mod-Kategorien fest verbaut sind: Lauf, Vordergriff, Lampe, Magazin, Schalldämpfer, Visier, Schaft. Gedacht vor allem für Unique-Waffen, die man nehmen muss, wie sie sind. Die eigenen Symbole erscheinen in fester Reihenfolge (links nach rechts wie oben) in der Waffenansicht unter den Werten („Mods“) und auf den Kacheln der Übersicht. Im Waffen-Formular per Chip an- und abwählen; CSV-Import, Vorlage und Export kennen die Spalte `mods`.
- **Fundort-Filter bei Waffen und Fahrzeugen:** „Alle“, „Mit Fundort“ oder „Von mir gefunden“. Standard für Gäste: alles mit Fundort; angemeldet: was du selbst gefunden (als Pin eingetragen) hast. Die Zeile über den Kacheln nennt den aktiven Filter, „alle zeigen“ hebt ihn auf.
- **Verzweigung erledigt:** Ist ein Strang komplett abgehakt, wird auch die Nummer der Verzweigung grün.

## v1.13.1 – Verzweigungsnummer in Schrittgröße (06.12.2026)

- Die Nummer der Verzweigung hat in Puzzle-Ansicht und Editor dieselbe Größe wie die Schrittnummern.

## v1.13.0 – Werte-Boosts, neue Schrittnummern (06.12.2026)

- **Werte-Boost als Belohnung:** Puzzle können Gesundheit (Herz), Ausdauer (Blitz) oder Fokus (Auge) als Belohnung haben, ohne Betrag. Die Symbole in Farben wie im Spiel erscheinen bei der Belohnung im Puzzle und in der Puzzle-Liste.
- **Neue Schrittnummern bei Verzweigungen:** Die Verzweigung hat selbst eine Nummer, jeder Strang zählt eigenständig ab 1 (A1, A2 … B1 …), nach der Zusammenführung geht es mit der Nummer nach der Verzweigung weiter, statt nach dem längsten Strang. Bestehende Puzzle werden beim Deploy umnummeriert; Export/Import rechnen die Nummern ebenfalls neu.
- Spoiler-Schutz und Kartenlinien richten sich nach der Reihenfolge der Schritte statt nach den Nummern.

## v1.12.0 – Stränge zusammenführen (05.12.2026)

- Verzweigte Puzzle können wieder **zusammengeführt** werden: Im Puzzle-Editor unter den Strängen „Stränge zusammenführen“; die Schritte unter **Danach für alle** gelten für jeden Weg und zählen nach dem längsten Strang weiter (A2, B2, B3 → 4). Detailansicht, Fortschritt, Spoiler-Schutz und Kartenlinien berücksichtigen das; die Linien aller Stränge laufen dort zusammen.
- Im Puzzle-Editor ist ein Schritt jetzt eine eigene Komponente (gleich in allen Abschnitten).

## v1.11.2 – Frische Sicherung beim Holen (05.12.2026)

- `scripts/backup-pull.sh --jetzt` legt vor dem Holen auf dem Server eine frische Sicherung an. Ohne Option bleibt es wie bisher: Die neueste Sicherung ist die nächtliche von 03:30 Uhr.

## v1.11.1 – „Hinweis ohne Ort“ im Puzzle (05.12.2026)

- Im Puzzle-Editor steht neben „Hinweis auf Karte setzen“ jetzt **„Hinweis ohne Ort“**: Er öffnet gleich den Hinweis-Editor mit gesetztem Haken „Kein fester Ort“, ohne Umweg über das Fadenkreuz. Nach dem Speichern geht es zurück ins Puzzle, Abbrechen ebenso.

## v1.11.0 – Hinweise ohne festen Ort, Textkorrektur mit Freigabe (05.12.2026)

- **Hinweise ohne festen Ort** für Dinge, die zufällig irgendwo auftauchen (QR-Plakate, NPCs): im Menü **+ Neu → Hinweis ohne festen Ort** oder per Haken im Hinweis-Editor. Kein Marker auf der Karte, dafür Globus-Symbol und „Hinweis · überall“ in der Liste (auch im Kartenausschnitt-Filter); als Puzzle-Schritt nutzbar, die Puzzle-Linie springt zum nächsten Schritt mit Ort. Ein fester Ort lässt sich später nachtragen.
- **Textkorrektur in der Verwaltung:** Texte als JSON exportieren, korrigierte Datei als Vorschlag hochladen, jede Änderung alt/neu mit wortweiser Markierung prüfen und auswählen, übernehmen oder verwerfen. Zwischenzeitlich geänderte Texte werden als Konflikt erkannt und nicht überschrieben; übernommene Korrekturen stehen im Protokoll.

## v1.10.4 – Ursache des Docker-Problems behoben (05.12.2026)

- Die eigentliche Ursache der Startfehler auf dem MacBook: Die lokale `backend/.env` wurde aus `.env.example` erzeugt und übernahm dabei den Beispielpfad `LEONIDA_PUBLIC_DIR=/usr/www/users/benutzername/…`. Laravel suchte das Webverzeichnis dann dort, deshalb scheiterten Symlinks („No such file or directory“) und `artisan serve`. Der Startskript der Testumgebung leert `LEONIDA_PUBLIC_DIR` jetzt, auch in einer schon vorhandenen `.env`.

## v1.10.3 – Docker-Start bricht nicht mehr an leonida:link ab (05.12.2026)

- In der lokalen Testumgebung ist ein Fehler bei `leonida:link` nur noch eine Warnung; Bilder und Kacheln kommen dort über die Docker-Volumes.

## v1.10.2 – Docker ohne Symlinks (05.12.2026)

- Die lokale Testumgebung bindet `data/uploads` und `data/map` direkt als Volumes unter `backend/public/media` und `backend/public/map` ein, statt Symlinks anzulegen. Auf dem MacBook lehnte Docker Desktop Symlinks im eingebundenen Ordner ganz ab (auch relative), der App-Container startete nicht. `leonida:link` erkennt eingebundene Verzeichnisse und lässt sie in Ruhe; auf dem Server ändert sich nichts.
- Wer die Testumgebung schon einmal gestartet hat, löscht vorher einmalig die alten Symlinks: `rm backend/public/media backend/public/map`.

## v1.10.1 – Docker-Start auf weiteren Macs (05.12.2026)

- `leonida:link` verlinkt `public/media` und `public/map` relativ, wenn Docker Desktop das absolute Ziel (`/app/data/…`) ablehnt. Vorher brach der Start der lokalen Testumgebung auf manchen Macs mit „symlink(): No such file or directory“ ab. Auf dem Server bleibt es beim absoluten Link.

## v1.10.0 – Basismodell für Waffen (04.12.2026)

- Waffen können ein **Basismodell** aus dem Katalog bekommen, z. B. legendäre Varianten wie Longshot „Woodhatch“ → Sportflinte. Wie im Spiel zeigt ein senkrechter Strich auf jedem Balken den Wert des Basismodells, darunter die Abweichung. Die Waffenkachel in der Übersicht zeigt die Striche ebenfalls.
- Beim Basismodell stehen seine **Varianten** als Links; „Werte vom Basismodell übernehmen“ im Formular füllt die Werte als Startpunkt.
- Eine Waffe kann nicht ihr eigenes Basismodell sein (auch nicht über Umwege). Wird ein Basismodell gelöscht, bleiben die Varianten erhalten. Export und Import übernehmen die Verknüpfung.

## v1.9.0 – Handy-Ansicht (04.12.2026)

- **„+ Neu“ im Menü** statt des runden Plus-Buttons: Loot-Pin, Ort oder Hinweis wählen, dann mit dem Fadenkreuz auf der Karte setzen. Funktioniert von jeder Seite aus und am Handy wie am Computer. Das BTO-Logo unten rechts ist dadurch frei sichtbar.
- **Handy-Menü:** Auf schmalen Bildschirmen klappt die Navigation hinter ☰ zusammen, nichts ragt mehr seitlich aus dem Bild (Safari ließ die Seite vorher seitlich verschieben).
- **Liste als Leiste unten:** eingeklappt nur Griff und Suchfeld; Tippen ins Suchfeld oder auf den Griff klappt auf, Wischen am Griff klappt auf und zu.
- **Aufgeräumte Kartenecken am Handy:** Ebenen und „Ganze Karte“ oben rechts, Logo oben links, keine Zoom-Knöpfe (Zwei-Finger-Zoom). Quellenzeile kurz und einzeilig über der Liste, Meldungen oben.
- **iPhone/Safari:** Abstände zu Notch, Home-Leiste und schwebenden Browserleisten, kein automatisches Vergrößern von Text, kein Hineinzoomen beim Tippen in Eingabefelder, feine Linien zwischen den Kartenkacheln entfernt. Vollbild-Dialoge halten Abstand zu Notch und Home-Leiste.
- Katalogseiten am Handy: Suche und Filter in voller Breite.
- Prüfbefehl `leonida:check` sagt „Puzzle“ statt „Spuren“; Code-Kommentare ebenso.

## v1.8.2 – Rating statt Handling in der Kachel (04.12.2026)

- Die Zahlen mit Straßen- und Berg-Symbol in der Fahrzeug-Kachel sind jetzt das On- und Off-Road-**Rating** (0–1000) statt des Handlings.

## v1.8.1 – Handling als Zahl (04.12.2026)

- Fahrzeug-Kacheln zeigen On- und Off-Road-Handling als Zahl mit Straßen- bzw. Berg-Symbol in der Fußzeile zwischen Sitz-/Lagerplätzen und Fundorten statt als Balken. Ist die Kachel schmal, rutschen die Fundorte in eine zweite Zeile.

## v1.8.0 – Orte mit Beute, Lagerplätze (04.12.2026)

- **Orte mit Beute:** Ein Ort kann jetzt auch Loot haben, z. B. Geld beim Spirituosenladen oder Geld und Schmuck beim Juwelier. Im Ort-Editor gibt es dafür den Abschnitt **Beute** mit Loottypen, Beträgen, Voraussetzungen, Respawn und Codes. Auf der Karte liegt das Ort-Symbol dann in einem Ring in den Loot-Farben, in der Liste ebenso. Solche Orte zählen unter „Loot“ und bei den Loottyp-Chips mit. Loot-Pins lassen sich in Orte umwandeln, die Beute bleibt erhalten.
- **Neue Ort-Kategorie Juwelier** mit Diamant-Symbol.
- **Lagerplätze** bei Fahrzeugen (Formular, Detail, CSV-Import).
- **Fahrzeug-Kacheln** zeigen zusätzlich On-Road- (Straße) und Off-Road-Handling (Berg) sowie Sitz- und Lagerplätze.

## v1.7.1 – Neue Loot-Symbole (02.12.2026)

- Loot-Pins zeigen bei **Waffen** eine Pistole (angelehnt an das Ammu-Nation-Symbol) statt des Fadenkreuzes, bei **Drogen** eine Pille statt des Blatts und bei **Geld** ein $-Zeichen statt des Geldscheins. Auch die Waffenlisten in Pin- und Puzzle-Details nutzen die Pistole.

## v1.7.0 – Eigene Symbole, Hinweis-Filter und Puzzle-Verzweigung (02.12.2026)

- **Eigene Ort-Symbole** von BTO auf Karte, Liste und Filter: Ammu-Nation, Haltestelle, Restaurant, Friseur, Kleidung, Lebensmittel, Hafen, Pay 'n' Spray, Tankstelle, Bar, Tuning, Wohnung und das Easteregg.
- **Acht neue Ort-Kategorien** mit eigenem Symbol: Fast Food, Fitnessstudio, Elektronik, Pfandleihhaus, Schuhe, Spirituosen, Krankenhaus, Motorrad-Tuning.
- **gtadb-Orte entfernt:** Beim Deploy löscht eine Migration die übernommenen gtadb.org-Orte, die nie bearbeitet wurden. Bearbeitete oder mit Hinweisen und Puzzlen verknüpfte bleiben als eigene Orte erhalten. Der Schalter „Orte von gtadb.org zeigen“ und der Import-Befehl entfallen.
- **Hinweise als Filter-Chip** in der Reihe mit Autos, Drogen usw. statt eigenem Schalter: nur „Hinweise“ gewählt zeigt nur Hinweise, zusammen mit anderen Chips das Gewählte.
- **Puzzle-Verzweigung:** Nach den gemeinsamen Schritten kann sich ein Puzzle in 2–4 benannte Stränge teilen (z. B. Entscheidung A oder B). Schritte darin heißen A4, B4 …; Fortschritt und Spoiler-Schutz gelten entlang eines Wegs; auf der Karte führt von der Verzweigung aus je eine Linie in jeden Strang. Export und Import übernehmen die Stränge.

## v1.6.0 – Logo und GitHub-Link (27.11.2026)

- **BTO-Logo** unten rechts auf der Karte neben den Zoom-Knöpfen (72 px hoch, auf dem Handy 50 px), verlinkt auf das GitHub-Repository. Das Logo ist von der MIT-Lizenz ausgenommen (`LICENSE`, `NOTICE.md`).
- **GitHub-Link** in der Quellenzeile der Karte, im Benutzermenü („Leonida auf GitHub“) und auf der Seite „Quellen & Lizenzen“ (neuer Abschnitt „Leonida“).

## v1.5.5 – Deploy ohne NiaDB-Ordner (27.11.2026)

- Behoben: `deploy.sh` brach mit „pathspec 'imports' did not match any files“ ab, weil es noch den entfernten Ordner `imports/` mit ausliefern wollte. Die NiaDB-Daten werden auf dem Server nicht gebraucht (Import ist erledigt).
- `package-lock.json` mit Version und Lizenz aus `package.json` abgeglichen (keine Warnung „nicht committete Änderungen“ mehr beim Deploy).

## v1.5.4 – Exklusive Waffen, Easteregg-Filter, Community-Dateien (27.11.2026)

- **Ammu-Nation:** Das Feld heißt jetzt **Exklusive Waffen** statt „Waffensortiment“. Gedacht für Waffen, die es nur in diesem Laden gibt, nicht für das Standardsortiment. Technisch unverändert, vorhandene Einträge bleiben.
- **Eastereggs:** Statt eigenem Auswahlfeld (zeigen/ausblenden/nur) gibt es einen normalen Filter-Chip „Easteregg“ (nur Eastereggs). Ausblenden entfällt; das Ei-Symbol auf Karte und Liste bleibt. Eine gespeicherte Einstellung „ausblenden“ wird auf „alle“ zurückgesetzt.
- **GitHub:** `SECURITY.md` (Lücken privat melden), `CONTRIBUTING.md` (lokal starten, Tests, Doku) und Issue-Vorlagen für Fehler und Wünsche.

## v1.5.3 – Vorbereitung für ein öffentliches Repository (27.11.2026)

- **Lizenz:** MIT für den Code (`LICENSE`); Daten Dritter weiter nach `NOTICE.md`.
- **NiaDB-Daten nicht mehr im Repository:** Die Waffen- und Fahrzeugtabellen liegen nur noch lokal unter `data/imports/niadb/` (von Git ausgenommen), auch aus der Git-Historie entfernt. Skript, Import und Anleitung bleiben; der NiaDB-Import-Test läuft nur, wenn die Daten lokal vorhanden sind.
- Doku mit Platzhaltern statt der eigenen Serverpfade und Domain (Installation, Backup, `.env.example`, Deploy-Ausgabe, Server-Check).
- `NOTICE.md`: Hinweis auf die optional KI-hochgerechneten Kartenstufen.

## v1.5.2 – KI-Stufen bei Kartenupdates automatisch (27.11.2026)

- `map-import.sh` rechnet eine neue gtadb-Version automatisch per KI hoch, wenn es schon eine KI-Version gibt, und aktiviert mit `--activate` direkt die neue KI-Version. Nur geänderte Kacheln (samt Nachbarn) werden neu gerechnet, der Rest wird übernommen. Neue Optionen `--upscale` / `--no-upscale`.
- `map-import.sh` erkennt eine aktive KI-Version als „dieselbe gtadb-Version“ und importiert dann nicht unnötig neu.
- `map-upscale.sh --version NAME` rechnet eine bestimmte gtadb-Version hoch (statt der aktiven).

## v1.5.1 – Ebenen-Menü auf der Karte (27.11.2026)

- **Kartenebenen:** neues Symbol über den Zoom-Knöpfen unten rechts. Darin **Ortsnamen** (aus der Seitenleiste hierher verschoben) und, wenn die Kartenversion KI-Stufen hat, **Schärfere Zoomstufen 7–8** mit Hinweis „experimentell“. Ausgeschaltet nutzt die Karte nur die Originalkacheln bis Stufe 6; die Quellenzeile nennt die KI-Stufen nur, wenn sie aktiv sind. Einstellungen werden gemerkt, Esc oder Klick daneben schließt das Menü.

## v1.5.0 – Schärfere Karte bei starkem Zoom per KI (27.11.2026)

- **`scripts/map-upscale.sh`:** rechnet die Stufe-6-Kacheln mit Real-ESRGAN (×4) hoch und erzeugt die Zusatzstufen 7 und 8 als neue Kartenversion `<version>-ki`. Läuft auf dem Mac (Apple-Grafik), setzt nach Abbruch fort, übernimmt nach gtadb-Updates unveränderte Kacheln. Mit `--test` nur Downtown Vice City. Kacheln mit offenem Meer werden ohne KI vergrößert; Nachbarrand verhindert Nähte.
- Die Karte nutzt vorhandene Zusatzstufen automatisch (über das Manifest) und kennzeichnet sie in der Quellenzeile als „KI-hochgerechnet“ (CC BY verlangt einen Hinweis auf Änderungen).
- `map-upload.sh` zeigt bei KI-Versionen vorher Kachelzahl und Größe und fragt nach.

## v1.4.1 – Schärfere Karte auf Retina-Bildschirmen (27.11.2026)

- Auf hochauflösenden Bildschirmen (Retina, Pixeldichte ≥ 1,5) lädt die Karte halb so große Kacheln der nächstfeineren Stufe. Ein Kachelpixel entspricht dann einem Bildschirmpixel, die Karte ist bis Zoomstufe 5 deutlich schärfer. Gleiche Kacheln, keine neuen Daten.

## v1.4.0 – Ortsnamen auf der Karte (27.11.2026)

- **Ortsnamen-Ebene:** rund 150 Namen nach der offiziellen Leonida-Karte von Rockstar Games: 5 Regionen, Städte und Orte, Stadtteile, Inseln und Keys, Parks, Meere, Buchten, Seen und Flüsse sowie rund 30 Wahrzeichen. Weit herausgezoomt Regionen, Städte und Meere, beim Hineinzoomen Orte, dann Stadtteile, Inseln und Wahrzeichen; die Regionen verschwinden nah. Überlappende Namen werden nach Wichtigkeit ausgeblendet, die Schrift wächst mit dem Zoom.
- Übernommen sind nur Namen und Lage, nicht das Kartenbild. Die Lage wurde per Bildabgleich (1293 Passpunkte, Restfehler ≈ 2 m) auf die gtadb-Karte übertragen.
- Schalter **Ortsnamen auf der Karte** in der Seitenleiste (Standard an, wird gemerkt). Quellenangabe unter „Quellen & Lizenzen“.

## v1.3.0 – Puzzle-Ansicht, ganze Karte (26.11.2026)

- **Aktives Puzzle auf der Karte:** Karte und Liste zeigen nur noch die Hinweise des Puzzles und die mit ihnen verknüpften Orte (verdeckte Schritte bleiben verdeckt). In der Seitenleiste steht, welches Puzzle aktiv ist, mit **Puzzle schließen**. Die API liefert dafür je Schritt `pin.place_id`.
- **Ganze Karte zeigen:** neue Schaltfläche zwischen + und −, zentriert die komplette Karte (ohne dass die Seitenleiste etwas verdeckt).

## v1.2.1 – Filter, „Meine“ im Katalog, verschiebbare Dialoge (26.11.2026)

- **Filter unter „Alles“:** Sind Ort-Kategorien oder Loottypen gewählt, zeigen Karte und Liste nur noch das Gewählte. Nur „Ammu-Nation“ angeklickt zeigt jetzt nur Ammu-Nation-Läden statt zusätzlich aller Loot-Pins.
- **Ersteller „Meine“ bei Waffen und Fahrzeugen:** zeigt auch Einträge, die man bearbeitet hat (zuletzt geändert oder laut Änderungsprotokoll angelegt, geändert oder Bild gesetzt), nicht nur selbst angelegte. Die API liefert dafür `editor_ids` je Eintrag.
- **Dialoge verschiebbar:** Fenster über der Karte (Pin-Details, Editor usw.) lassen sich am Computer an der Titelleiste verschieben; Doppelklick setzt sie zurück. Auf dem Handy bleiben sie bildschirmfüllend.

## v1.2.0 – Ammu-Nation-Sortiment, Ortsfarben wie im Spiel (26.11.2026)

- **Waffensortiment für Ammu-Nation:** Orte der Kategorie Ammu-Nation führen eine Liste ihrer Waffen. Der Laden erscheint bei diesen Waffen als Fundort (ohne „über Hinweis“). Wechselt der Ort die Kategorie, entfällt das Sortiment.
- **Ortsfarben:** Orte ohne eigene Farbe (Ammu-Nation, Bar, Tankstelle usw.) sind jetzt rosé mit schwarzem Symbol wie die Kartensymbole im Spiel statt grau, auf der Karte, in der Liste und im Editor.
- **Fahrzeuge:** Sicherheit „Nicht angegeben“ heißt jetzt „Ohne“; beim Zugang gibt es neu „Ohne“. Der CSV-Import nimmt weiterhin auch „Nicht angegeben“ an.

## v1.1.2 – Deploy: keine alte Release mehr aus dem OPcache (26.11.2026)

- Behoben: Bild-Upload in Hinweis-Schritten meldete „Unbekannter API-Pfad“. Das Web-PHP lieferte über den OPcache noch `bootstrap/app.php` einer alten Release und damit deren Routen (ohne `/api/media`). Die Startdatei im Webverzeichnis löst den Symlink `current` jetzt selbst auf (`realpath`), dadurch ist jeder Pfad pro Release eindeutig. Nach einem Deploy kann es bis zu 2 Minuten dauern (`realpath_cache_ttl`), bis alle PHP-Prozesse die neue Release nutzen.

## v1.1.1 – Ort aus dem Hinweis anlegen, Art festgelegt (26.11.2026)

- **Neuer Ort direkt aus dem Hinweis:** Im Feld „Ort“ den Namen tippen und „… als neuen Ort auf der Karte anlegen“ wählen (oder den Knopf darunter). Der Hinweis wird geparkt, der Ort per Fadenkreuz gesetzt und gespeichert, danach geht es mit allen Eingaben und verknüpftem Ort zurück in den Hinweis. Funktioniert auch beim Hinweis für einen Puzzle-Schritt.
- **Art bleibt fest:** Ein gespeicherter Hinweis lässt sich nicht mehr in Loot oder Ort umwandeln, ein Ort, auf den Hinweise verweisen, nicht mehr in eine andere Art. Gilt in der Oberfläche und auf dem Server (422).

## v1.1.0 – Puzzle und ausgebaute Hinweise, Testumgebung mit Server-Daten (26.11.2026)

- **„Spuren“ heißen jetzt „Puzzle“** (Menü, Seiten, Adressen `/puzzle`; alte Links `/spuren/…` leiten weiter).
- **Puzzle-Belohnung:** Fahrzeuge und Waffen am Puzzle; angezeigt im Puzzle, in der Liste und bei Waffe bzw. Fahrzeug unter „Belohnung in“.
- **Puzzle-Schritte:** Name, darunter Beschreibung, dann der Hinweis. Schritte zeigen nur noch auf **Hinweise**; „Hinweis auf Karte setzen“ legt immer einen Hinweis an. Bisherige Verknüpfungen zu anderen Pins wurden gelöst (Schritt bleibt).
- **Hinweise** verknüpfen einen vorhandenen **Ort** sowie **Fahrzeuge** und **Waffen**. Mit Ort erscheint dieser bei den verknüpften Fahrzeugen und Waffen als Fundort („über Hinweis“), ohne Ort nicht. Orte zeigen „Hinweise zu diesem Ort“.
- **Hinweis-Schritte** statt Galerie: Text und optional Bild je Schritt. Ansicht mit festem Kopf (Titel bis Verknüpfungen), darunter scrollen nummerierte Schritte mit Trennlinie, Bild über dem Text. Vorhandene Galeriebilder von Hinweisen wurden zu Schritten.
- Bilder lassen sich vorab hochladen (`POST /api/media`); unbenutzte löscht `leonida:media-cleanup` (läuft bei jedem Deploy und nachts im Scheduler).
- **Lokale Testumgebung mit Server-Daten:** `scripts/backup-pull.sh` kopiert zusätzlich die neueste Sicherung nach `data/server-backup/` und die Bilder nach `data/uploads/`; `docker compose up` spielt sie über `leonida:restore-latest` ein (passender Migrationsstand, danach neuere Migrationen).
- Sicherung/Wiederherstellung berücksichtigt Selbstbezüge (Hinweis → Ort); Export/Import enthält Ort, Schritte und Belohnungen.

## v1.0.2 – Backup-Ziel einstellbar (26.11.2026)

- `scripts/backup-pull.sh` liest den Zielordner aus `LEONIDA_BACKUP_TARGET` in `deploy.env` (z. B. `~/Nextcloud/Backup/Leonida`, damit die Sicherungen zusätzlich in der Cloud liegen).

## v1.0.1 – Sicherungen auf den Mac holen (26.11.2026)

- Neu: `scripts/backup-pull.sh` holt Datenbank-Sicherungen und Bilder vom Server nach `~/LeonidaBackup` (nur Neues, nie löschen, Protokollzeile je Lauf). Doku in `docs/BACKUP.md`.

## v1.0.0 – Erste vollständige Version (26.11.2026)

- **Eastereggs**: Jeder Pin (Loot, Ort oder Hinweis) kann als Easteregg markiert werden und erscheint dann auf der Karte immer mit dem grünen Ei-Symbol. Filter in der Seitenleiste: zeigen, ausblenden oder nur Eastereggs. API: Feld `is_easteregg`, Index-Feld `e`, Suche `egg=1|0`.
- **Pin-Details als Dialog** in der Mitte der Karte (Größe wie der Bearbeiten-Dialog, scrollbar, auf dem Handy bildschirmfüllend). Bilder stehen direkt unter der Beschreibung.
- **Legendäre Waffen**: Name zusätzlich zum Stern in Gelb (Katalog, Waffenseite, Pin-Details, Auswahl).
- Spurleiste: ← / → fliegt zum Schritt, ohne den Dialog zu öffnen; die Nummer auf der Karte öffnet ihn.
- Fehler behoben: Auf Seiten mit eigener Nummer in der Adresse (z. B. `/spuren/1`) hätte die im Hintergrund gehaltene Karte einen gleichnamigen Pin geöffnet.
- Browser-Tests um Eastereggs, Dialog und gelbe Waffennamen erweitert.

Mit 1.0 sind alle Punkte der ursprünglichen Planung umgesetzt: Karte mit lokalen Kacheln, Loot-, Orts- und Hinweis-Pins, Waffen- und Fahrzeugdatenbank mit Werten und Ratings, Spuren, Rollen und Rechte, Export/Import, getestete Sicherung und Wiederherstellung, Installationsprüfung, Dokumentation und automatische Tests.

## v0.9.5 – Vorbereitung 1.0 (25.11.2026)

- **`php artisan leonida:check`**: prüft Konfiguration (`APP_DEBUG`, `APP_KEY`, `APP_URL`), PHP und Erweiterungen, Datenbank und offene Migrationen, aktiven Administrator, Schreibrechte, Karte, Document Root sowie Alter und Protokoll der letzten Sicherung. Läuft automatisch am Ende von `deploy.sh`.
- **Browser-Tests** mit Playwright (`npm run e2e`): Gast-Ansicht und gtadb-Schalter, Rechte der Bearbeiter, Hinweis mit Code anlegen, Spur mit „Auf Karte setzen“ und Fortschritt pro Person, Ersteller-Filter, Benutzer anlegen über das Menü. Eigene Testdatenbank `leonida_e2e` mit `leonida:e2e-seed`.
- **Kurzanleitung für Bearbeiter** (`docs/ANLEITUNG.md`); README auf aktuellem Stand (Pin-Arten, Spuren, Rollen); Entwicklungs- und Installationsdoku ergänzt.
- Code-Stil einheitlich (Laravel Pint), keine bekannten Sicherheitslücken in den Abhängigkeiten (`composer audit`, `npm audit`).

## v0.9.4 – Backups auf Hetzner (25.11.2026)

- **Fehler behoben:** Auf Hetzner entstand kein einziges Backup, weil dort nur `pg_dump` 15 installiert ist, die Datenbank aber Version 17 hat (`server version mismatch`).
- `leonida:backup` nimmt jetzt ein passendes `pg_dump` (auch unter `/usr/lib/postgresql/*/bin` oder per `LEONIDA_PG_DUMP`) und sichert sonst selbst per PHP als `*.json.gz`: alle Tabellen in einem konsistenten Stand, ohne Cache und Sitzungen.
- Neu: `leonida:restore <datei> [--check]` stellt eine PHP-Sicherung in einer Transaktion wieder her und prüft vorher den Migrationsstand.
- Das Backup-Protokoll des Schedulers steht in `storage/logs/backup.log`; Aufräumen berücksichtigt beide Formate.
- Doku: Cron-Zeile mit dem echten Pfad (`/usr/home/derbto/...`, `/usr/bin/php`), Rücksicherung, rsync über den SSH-Alias `hetzner`.

## v0.9.3 – gtadb-Orte unabhängig vom Ersteller (25.11.2026)

- Der Schalter „Orte von gtadb.org zeigen“ wirkt jetzt unabhängig vom Ersteller-Filter: z. B. „Meine“ + gtadb zeigt die eigenen Pins und zusätzlich alle gtadb-Orte.

## v0.9.2 – Korrektur gtadb-Kennzeichnung (25.11.2026)

- Alle bis dahin vorhandenen Pins werden einmalig als gtadb-Orte gekennzeichnet. Die Erkennung über die UUID aus v0.9.1 hatte auf dem Server nicht gegriffen, sodass der Schalter „Orte von gtadb.org zeigen“ dort wirkungslos war.

## v0.9.1 – Filter gtadb-Orte und Ersteller (25.11.2026)

- Neuer Schalter **„Orte von gtadb.org zeigen“** in der Sidebar, standardmäßig aus. Übernommene Orte sind über das neue Feld `source = 'gtadb'` gekennzeichnet (vorhandene per Migration erkannt).
- **Ersteller-Filter** statt „Nur meine“: Alle, Meine oder ein bestimmter Benutzer, in der Sidebar sowie bei Waffen, Fahrzeugen und Spuren. Nur für Angemeldete sichtbar; `/api/meta` liefert die Benutzerliste (`authors`) nur angemeldet.
- Pin-Index mit Feld `o` (Herkunft); Export/Import übernimmt die Herkunft.

## v0.9 – Rechte für Bearbeiter, Pins direkt aus der Spur (25.11.2026)

- **Rechte**: Bearbeiter dürfen Pins und Spuren anlegen, aber nur ihre eigenen ändern, verschieben oder löschen (auch Bilder). Einträge anderer und solche ohne Ersteller (z. B. importierte Orte) sind für sie gesperrt. Den eigenen Fortschritt in Spuren hakt weiterhin jede Person ab.
- **Katalog nur für Administratoren**: Waffen, Fahrzeuge und Auswahllisten anlegen, ändern und löschen dürfen nur Administratoren. Bearbeiter wählen vorhandene Einträge aus.
- Die Oberfläche blendet nicht erlaubte Knöpfe aus; der Server prüft unabhängig davon (403 mit Hinweis).
- **Pins aus dem Spur-Editor setzen**: „Auf Karte setzen“ bei einem Schritt öffnet die Karte mit Fadenkreuz, danach den Pin-Dialog (Hinweis, Titel vom Schritt) und kehrt mit zugeordnetem Pin in den Editor zurück.
- Benutzermenü: **„Benutzer anlegen“** für Administratoren (springt direkt ins Formular). Rolle „Editor“ heißt jetzt „Bearbeiter“, mit Erklärung der Rechte.

## v0.8 – Spuren, Hinweise, „Nur meine“ (25.11.2026)

- **Spuren**: Stationen in fester Reihenfolge (A → B → C → Loot). Jeder Schritt hat eine kurze Beschreibung, optional Details und optional einen Pin; Schritte ohne Ort („Auf den Anruf warten“) sind erlaubt. Schritte können **parallel** sein (2a/2b, Reihenfolge egal).
- Neue Seite **Spuren** (Liste mit Fortschritt, Filter „Nur meine“/„Nur offene“) und Detailseite mit Bearbeiten, Löschen und **Spoiler-Schutz** (spätere Schritte erst nach dem Abhaken oder per „Aufdecken“).
- **Auf der Karte**: nummerierte Schritte, gestrichelte Verbindungslinie (verzweigt bei parallelen Schritten), übrige Marker abgedunkelt, Leiste mit Schritt zurück/weiter und Abhaken. Im Pin-Detail steht „Schritt 2 von 4 in …“.
- **Fortschritt pro Person**: jede angemeldete Person hakt Schritte für sich ab; zurücksetzbar.
- Neue Pin-Art **Hinweis** (türkise Raute mit Lupe) für Zwischenstationen: Name, Beschreibung, Bilder und Codes. In der Sidebar eigener Modus „Hinweise“ und Schalter „Hinweise zeigen“; Rechtsklick „Neuer Hinweis hier“.
- **„Nur meine Einträge“**: Filter in der Sidebar (Pins), bei Waffen, Fahrzeugen und Spuren. API: `author=<id>` bei `/api/pins/search`, `/api/weapons`, `/api/vehicles`, `/api/trails`; Pin-Index mit Feld `u`.
- Export/Import enthält Spuren (Fortschritt nicht, der gehört zu den Benutzerkonten).

## v0.7 – Katalog-Import und NiaDB-Daten (25.11.2026)

- **CSV-Import für Waffen und Fahrzeuge** unter Verwaltung → Export & Import (Probelauf, Vorlage zum Herunterladen) und als Befehl `php artisan leonida:catalog-import`. Zuordnung über den Namen, leere Zellen ändern nichts, vorhandene Werte bleiben ohne „Überschreiben“ erhalten. Neue Listenwerte werden angelegt. Fehlerhafte Zeilen werden mit Zeilennummer gemeldet und übersprungen.
- Neue Felder **Quelle** (`source_name`, `source_url`) bei Waffen und Fahrzeugen; Anzeige als „Daten von …“ mit Link auf der Karte.
- **Startbestand aus NiaDB** (meowdb.com/gta6, Weiterverwendung mit Quellenlink erlaubt): 153 Waffen (118 mit Werten, 81 als legendär erkannt) und 235 Fahrzeuge (122 mit Werten und Ratings) in `imports/niadb/`. Bilder wurden nicht übernommen.
- `deploy.sh` liefert den Ordner `imports/` mit aus.

## v0.6 – Legendäre Waffen (25.11.2026)

- Neues Waffenfeld **Legendär / Unique** (Ja, Nein oder unbekannt). Legendäre Waffen tragen einen gelben Stern hinter dem Namen: auf der Waffenkarte, in der Übersicht, im Pin und in der Waffenauswahl.
- Waffenübersicht mit Filter „Nur legendäre“; API: `?legendary=1`.

## v0.5 – Aufräumen Karte (25.11.2026)

- Community-Karten und Ebenen-Auswahl entfernt, Leonida zeigt nur noch die Satellitenkarte. `map-import.sh` holt standardmäßig nur noch `day` (ca. 90 MB).
- Ammu-Nation hat jetzt eine Pistole als Symbol.

## v0.4 – Orte (POIs) (25.11.2026)

- Neue Pin-Art **Ort (POI)** mit 21 Kategorien (POI Allgemein, Photo, Ammu-Nation, Bar, Tankstelle, Lebensmittel, Kleidung, Tattoo, Garage, Auto-Tuning, Frisör, Pay & Spray, Autowerkstatt, Flughafen, Hafen, Militär, Restaurant, Wohnung, Rennen, Bus- und Bahnhaltestelle). Orte haben nur Name, Beschreibung und Bilder.
- Marker als abgerundete Quadrate in der Kategoriefarbe, graue Kategorien kleiner; eigene Cluster getrennt von Loot.
- Sidebar: Umschalter Alles / Loot / Orte, aufklappbare Kategorie-Filter mit Anzahl. Loot-Filter wirken nur auf Loot, Kategorie-Filter nur auf Orte.
- Rechtsklick-Menü: „Neuer Loot-Pin hier“ und „Neuer Ort (POI) hier“; im Dialog lässt sich die Art umschalten.
- `php artisan leonida:import-gtadb-pois`: übernimmt markierte Orte aus den gtadb.org-Landmarken (aktuell 159), mit Quellenlink; erneute Läufe legen nur neue Orte an.
- Links in Beschreibungen sind klickbar.
- API: Felder `kind`, `poi_type`; Suche mit `kind` und `poi[]`; Export/Import enthält Orte.

## v0.3 – Live auf leonida.derbto.de (25.11.2026)

- Erstes Deployment auf dem Hetzner-Webhosting (PHP 8.4, PostgreSQL 17).
- Server-Layout angepasst: öffentliche Dateien im Document Root, Code und `.env` im Home (der Webserver darf das Home nicht betreten).
- `deploy.sh`: Build über Docker, wenn PHP/Composer/Node lokal fehlen; kein `view:cache`; Rollback kopiert auch die öffentlichen Dateien zurück.
- `map-upload.sh`: lädt in `<Document Root>/map`, nur rsync-Optionen, die auch macOS kennt.
- Doku für Installation und Backup auf den echten Aufbau aktualisiert.

## v0.2 – Erste vollständige Version (25.11.2026)

**Karte und Pins**
- Vollbild-Karte mit eigener Leaflet-Projektion für die gtadb.org-Kacheln; Ebenen „Satellit (Tag)“ und drei Community-Karten, Detail-Overlays zuschaltbar.
- Pins mit Titel, Beschreibung, Loottypen, Waffen, Fahrzeugen, Beträgen (Drogen, Schmuck, Geld), Codes, Bildern, Hinweisen, Respawn und Status. Nur Titel und Position sind Pflicht.
- Marker in Loottyp-Farben, Ring mit Segmenten bei mehreren Typen, gestrichelt bei „unbestätigt“, grau bei „nicht mehr verfügbar“. Clustering mit Farbanteilen.
- Anlegen per Rechtsklick oder „+“-Button mit Fadenkreuz, Bearbeiten in schwebenden Dialogen, Verschieben per Ziehen, Löschen, Direktlink `/pin/<id>`.
- Sidebar: Suche (Titel, Beschreibung, Waffen, Fahrzeuge, Codes), Loottyp-Filter (ODER, auch „Ohne Loottyp“), Trefferzahl, alphabetische Liste mit virtuellem Scrollen, „Nur im Kartenausschnitt“.
- Kartenposition, Zoom, Ebene, Filter und Sidebar-Zustand bleiben im Browser gespeichert.

**Katalog**
- Waffen und Fahrzeuge als eigene Übersichten und Detailkarten nach Vorgabe, Werte als Balken, Fahrzeug-Ratings hervorgehoben, Fundorte mit Sprung zur Karte.
- Werte-Eingabe mit synchronem Schieberegler und Zahlenfeld, „unbekannt“ getrennt von 0.
- Dynamische Auswahllisten mit Neuanlage im Dropdown und Dublettenschutz; Admin kann umbenennen, zusammenführen und löschen.
- Neue Waffe bzw. neues Fahrzeug direkt aus dem Pin-Dialog anlegen.

**Bilder**
- Upload per Datei, Drag-and-drop und Zwischenablage; Prüfung anhand des Inhalts, Neukodierung als WebP, Vorschaubilder, Metadaten entfernt.
- Galerie mit Pfeilen, Zähler, Beschreibung und Lightbox; Sortieren und Beschreibungen im Bearbeiten-Dialog.

**Benutzer und Sicherheit**
- Rollen Administrator und Editor, Administrator **BTO** aus der `.env`, Passwortwechsel beim ersten Anmelden erzwungen, Argon2id/bcrypt.
- Serverseitige Rechteprüfung, CSRF-Schutz, Login-Drosselung, Sicherheits-Header (CSP, `noindex`), Audit-Protokoll.

**Betrieb**
- Laravel 12 für Hetzner-Webhosting, `scripts/deploy.sh` mit Release-Verzeichnissen und Rollback.
- Export/Import aller Daten als ZIP mit Probelauf; `leonida:backup` per Cronjob; `leonida:migrate-coords` für Kartenwechsel.
- Docker-Compose-Umgebung für die lokale Entwicklung.
- Tests: 75 Backend-Tests, 8 Frontend-Tests, 10 Skript-Tests; Kernabläufe im Browser durchgespielt.

Bekannte Einschränkungen:
- `deploy.sh`, `map-upload.sh` und `server-check.php` sind noch nicht gegen das echte Webhosting gelaufen.
- `docker-compose.yml` ist noch nicht getestet (in der Entwicklungsumgebung stand kein Docker-Dienst zur Verfügung).
- `leonida:backup` braucht `pg_dump` auf dem Server; fehlt es, bleiben die Hetzner-Sicherungen und der ZIP-Export.

## v0.1 – Grundgerüst (24.11.2026)

- Konzept freigegeben: Vue 3 + Leaflet, Laravel 12, PostgreSQL auf Hetzner-Webhosting L/XL.
- `scripts/map-import.sh`, `scripts/map-upload.sh`, `scripts/server-check.php`, Dokumentation, Skript-Tests.
