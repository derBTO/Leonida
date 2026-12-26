# Leonida – Kurzanleitung für Bearbeiter

Leonida ist eine gemeinsame Karte für GTA VI. Ansehen kann sie jeder unter https://leonida.derbto.de. Wer Einträge anlegen möchte, braucht ein Konto vom Administrator.

## Anmelden

Oben rechts auf **Anmelden** klicken. Beim ersten Mal muss das Startpasswort geändert werden (mindestens 10 Zeichen). Das Passwort lässt sich später im Benutzermenü ändern.

## Was du darfst

| | Bearbeiter | Administrator |
|---|---|---|
| Pins, Hinweise und Puzzle anlegen | ja | ja |
| Eigene Einträge ändern, verschieben, löschen | ja | ja |
| Einträge anderer ändern oder löschen | nein | ja |
| Waffen und Fahrzeuge anlegen oder ändern | nein, nur aus dem Katalog auswählen | ja |
| Eigenen Fortschritt in Puzzlen abhaken | ja | ja |

Fehlt eine Waffe oder ein Fahrzeug im Katalog, bitte den Administrator fragen.

**Basismodell (Administrator):** Viele legendäre Waffen sind Varianten einer normalen Waffe mit anderen Werten. Im Waffen-Formular unter **Basismodell** die normale Waffe wählen; „Werte vom Basismodell übernehmen“ füllt die Werte als Startpunkt. In der Waffenansicht zeigt dann ein senkrechter Strich auf jedem Balken den Wert des Basismodells, darunter steht die Abweichung (z. B. „+0,8 zum Basismodell“), auch die Kacheln der Übersicht zeigen die Striche. Beim Basismodell stehen umgekehrt alle seine Varianten.

**Mods (Administrator):** Im Waffen-Formular unter **Mods** die Kategorien anklicken, die die Waffe fest verbaut hat (Lauf, Vordergriff, Lampe, Magazin, Schalldämpfer, Visier, Schaft), etwa bei Unique-Waffen. Die Symbole erscheinen wie im Spiel in dieser Reihenfolge in der Waffenansicht unter den Werten und auf den Kacheln.

**Textkorrektur (Administrator):** Unter **Verwaltung → Textkorrektur** lassen sich alle Texte auf Rechtschreibung und Grammatik prüfen:

1. **Texte exportieren** lädt eine JSON-Datei mit allen Titeln, Beschreibungen, Hinweis-Schritten, Codes, Bildunterschriften, Puzzle-Texten und Katalog-Notizen.
2. Die Datei korrigieren (nur „text“ ändern) – oder Claude geben bzw. Claude die neueste Server-Sicherung korrigieren lassen.
3. Die korrigierte Datei **als Vorschlag hochladen**. Geändert wird noch nichts.
4. Jede Änderung erscheint mit **Alt** und **Neu** nebeneinander, Gestrichenes rot, Neues grün. Häkchen setzen und **Auswahl übernehmen** oder **Auswahl verwerfen**.

Wurde ein Text seit dem Export von jemandem geändert, steht er als **Konflikt** da und wird nicht überschrieben; der Vorschlag kann dann nur verworfen werden. Übernommene Korrekturen stehen im Protokoll.

## Die drei Pin-Arten

| Art | Wofür | Symbol |
|---|---|---|
| **Loot-Fundort** | Fahrzeuge, Waffen, Drogen, Schmuck, Geld, mit Beträgen, Codes, Status und Respawn | runder Marker mit farbigem Ring und Symbol: Auto, Pistole (Waffen), Pille (Drogen), Diamant (Schmuck), $ (Geld) |
| **Ort (POI)** | feste Orte wie Tankstelle, Restaurant, Ammu-Nation, Krankenhaus, Wohnung | eigenes Symbol (Ammu-Nation, Tankstelle, Bar, Friseur, Fast Food, Fitnessstudio, Elektronik, Pfandleihhaus, Schuhe, Spirituosen, Krankenhaus, Motorrad-Tuning, Flugzeug, Hubschrauber, Stuntsprung u. a.); sonst farbiges Quadrat, ohne eigene Farbe rosé mit schwarzem Symbol wie im Spiel; mit Beute zusätzlich ein Ring in den Loot-Farben |
| **Hinweis** | Station eines Puzzles: Treffpunkt, Zettel, Code an einer Tür, mit Schritt-für-Schritt-Anleitung | türkise Raute mit Lupe |

## Pin anlegen

- **Am Computer:** mit der rechten Maustaste auf die Karte klicken und „Neuer Loot-Pin hier“, „Neuer Ort (POI) hier“ oder „Neuer Hinweis hier“ wählen.
- **Über das Menü (auch am Handy):** oben auf **+ Neu** (am Handy im Menü ☰ unter „Neu auf der Karte setzen“) und Loot-Pin, Ort oder Hinweis wählen. Die Karte unter das Fadenkreuz schieben, „Hier setzen“.

Beim Anlegen lässt sich die Art oben noch umschalten. Später nicht mehr bei Hinweisen und bei Orten, auf die Hinweise verweisen. Mit **Easteregg** markierte Pins erscheinen auf der Karte immer mit dem grünen Ei, egal ob Auto, Ort oder Hinweis. Pflicht ist nur der Titel. Unbekannte Werte einfach leer lassen; „unbekannt“ ist etwas anderes als 0.

**Bilder:** Dateien in das Bildfeld ziehen, auswählen oder einen Screenshot direkt mit Strg/⌘+V einfügen. Die Reihenfolge lässt sich per Ziehen ändern. Kommt beim Hineinziehen keine Datei an, erscheint ein Hinweis: Meist liegt die Datei auf einem externen Laufwerk, für das der Browser keine macOS-Freigabe hat (Systemeinstellungen → Datenschutz & Sicherheit → Dateien und Ordner). Datei dann erst z. B. auf den Schreibtisch kopieren oder die Freigabe erteilen.

**Ammu-Nation:** Bei Orten der Kategorie Ammu-Nation lassen sich unter **Exklusive Waffen** die Waffen eintragen, die es nur in diesem Laden gibt. Das normale Sortiment, das jeder Laden führt, wird nicht erfasst. Der Laden erscheint dann bei diesen Waffen als Fundort.

**Orte mit Beute:** Gibt es an einem Ort etwas zu holen, etwa Geld beim Überfall auf einen Spirituosenladen oder Geld und Schmuck beim Juwelier, unter **Beute** die Loottypen wählen. Dann lassen sich wie bei Loot-Pins Beträge, Voraussetzungen, Respawn und Codes eintragen. Auf der Karte liegt das Ort-Symbol dann in einem Ring in den Loot-Farben. Solche Orte erscheinen auch unter „Loot“ und bei den Loottyp-Chips. Einen bestehenden Loot-Pin machst du zum Ort, indem du ihn bearbeitest, oben auf **Ort (POI)** umschaltest und eine Kategorie wählst; die Beute bleibt erhalten.

**Verschieben:** Pin öffnen, „Verschieben“, Marker an die richtige Stelle ziehen, „Position speichern“.

## Hinweise

Ein Hinweis ist eine Station auf dem Weg zu einer Belohnung. Er hat:

- **Titel, Beschreibung und Codes** wie andere Pins.
- **Verknüpfungen:** einen vorhandenen **Ort** sowie beliebig viele **Fahrzeuge** und **Waffen**. Ist ein Ort gewählt, taucht er bei diesen Fahrzeugen und Waffen automatisch als Fundort auf. Ohne Ort entfällt das. Gibt es den Ort noch nicht: Namen ins Feld tippen, „… als neuen Ort auf der Karte anlegen“ wählen, den Ort unter dem Fadenkreuz setzen und speichern. Danach öffnet sich der Hinweis wieder, mit dem neuen Ort verknüpft.
- **Schritte:** die eigentliche Anleitung. Jeder Schritt hat einen Text und optional ein Bild oder ein kurzes Video (hochladen, hineinziehen oder mit Strg/⌘+V einfügen; zum Ziehen ohne Datei siehe **Bilder** oben). Reihenfolge mit den Pfeilen ändern.
- **Videos:** MP4 mit H.264 oder WebM, bis 20 MB und 2 Minuten (Server-Einstellung). iPhone-Videos (.mov, HEVC) spielen nicht alle Browser ab und werden abgelehnt; am iPhone unter Einstellungen → Kamera → Formate „Maximale Kompatibilität“ wählen oder das Video als MP4 exportieren. Beim Hochladen zeigt das Feld den Fortschritt in Prozent; danach lässt sich das Video schon im Editor abspielen.
- **Video zu groß?** Auf dem Mac verkleinern: `scripts/video-shrink.sh clip.mp4` (H.264, höchstens 1080p und 30 fps; `--hoehe 720`, `--qualitaet 28` und `--von 0:05 --bis 0:25` machen es kleiner). PS5-Clips mit 40 Sekunden landen so meist bei 8–15 MB.
- **YouTube:** Für längere Videos im Schritt auf **YouTube** klicken und den Link einfügen (nicht gelistet reicht; `?t=42` startet bei Sekunde 42). Ein Schritt hat entweder Bild/Video oder YouTube-Link. Auf der Seite steht zuerst nur ein Platzhalter; YouTube wird erst nach Klick geladen (über youtube-nocookie.com). Wird das Video auf YouTube gelöscht oder privat gestellt, ist es auch hier weg.

**Hinweise ohne festen Ort:** Manches taucht zufällig irgendwo auf, etwa ein QR-Code auf Plakaten oder ein NPC, der einem überall begegnen kann. Dafür im Menü **+ Neu → Hinweis ohne festen Ort** wählen, im Puzzle-Editor beim Schritt **Hinweis ohne Ort** oder im Hinweis-Editor „Kein fester Ort – kann überall auftauchen“ anhaken. Solche Hinweise haben keinen Marker auf der Karte, stehen aber mit Globus-Symbol in der Liste („Hinweis · überall“, auch bei „Nur im Kartenausschnitt“) und lassen sich wie jeder Hinweis als Puzzle-Schritt verwenden; die Linie des Puzzles springt dann einfach zum nächsten Schritt mit Ort. Einen Ort mit Fundort-Verknüpfung haben sie nicht. Stellt sich später ein fester Ort heraus: bearbeiten, Haken entfernen, speichern – der Hinweis landet in der Kartenmitte und lässt sich mit „Verschieben“ an die richtige Stelle ziehen.

In der Ansicht bleibt oben alles vom Titel bis zu den Verknüpfungen stehen; darunter laufen die Schritte durch: Nummer mit Trennlinie, dann das Bild (falls vorhanden), darunter der Text. Ein Klick auf ein Bild öffnet es groß; Videos laufen mit der normalen Steuerleiste (Start, Ton, Vollbild) direkt im Schritt und werden erst beim Abspielen geladen. Hinweise haben statt einer Bildergalerie diese Schritte.

## Puzzle

Ein Puzzle verbindet Hinweise in fester Reihenfolge und führt zu einer **Belohnung**, zum Beispiel: Moses im Diner treffen → Zeitung lesen → Code am Tor → Belohnung Gil's Kalinga .50.

1. Oben auf **Puzzle**, dann **Neues Puzzle**.
2. Name und Beschreibung eintragen, unter **Belohnung** die Fahrzeuge und Waffen auswählen, die es am Ende gibt. Gibt es einen **Werte-Boost**, Gesundheit (Herz), Ausdauer (Blitz) oder Fokus (Auge) anklicken; ein Betrag ist nicht nötig, das Symbol erscheint bei der Belohnung.
3. Für jeden Schritt Name und Beschreibung eintragen und den passenden **Hinweis** über die Suche auswählen. Fehlt er noch, legt **Hinweis auf Karte setzen** ihn direkt an; danach geht es im Puzzle weiter.
4. Schritte ohne Hinweis sind erlaubt, etwa „Auf den Anruf warten“.
5. **Parallel** ankreuzen, wenn die Reihenfolge zweier Schritte egal ist (sie heißen dann 2a und 2b).
6. Speichern.

**Verzweigung:** Hat ein Puzzle mehrere mögliche Enden, etwa weil man sich für A oder B entscheidet, unter den Schritten **Verzweigung hinzufügen** klicken. Es entstehen zwei **Stränge** (A und B) mit eigenem Namen, z. B. „Polizei rufen“ und „Selbst erledigen“. **Weiteren Strang** fügt bis zu vier hinzu. Die Schritte oben sind für alle gleich; danach geht es in genau einem Strang weiter. Die Verzweigung hat selbst eine Nummer, die Stränge zählen eigenständig ab 1: nach zwei gemeinsamen Schritten ist die Verzweigung 3, die Schritte heißen A1, A2 … und B1, B2 ….

**Zusammenführen:** Gibt es nach der Entscheidung wieder etwas, das alle machen können, egal welcher Strang gewählt wurde, unter den Strängen **Stränge zusammenführen** klicken. Die Schritte im Abschnitt **Danach für alle** gelten für jeden Weg und machen mit der Nummer nach der Verzweigung weiter, egal wie lang die Stränge sind (1, 2, Verzweigung 3, A1 | B1, B2, B3, B4 → 4). Auf der Karte laufen die Linien aller Stränge dort wieder zusammen. Nach der Zusammenführung gibt es keine weitere Verzweigung. Jeder Strang braucht mindestens einen Schritt. Bleibt beim Löschen nur ein Strang übrig, werden seine Schritte wieder gemeinsame Schritte.

Ist ein Strang komplett abgehakt, wird die Nummer der Verzweigung grün.

Der Fortschritt zählt entlang eines Wegs: gemeinsame Schritte (vor und nach der Verzweigung) plus der Strang, in dem du schon am weitesten bist (ohne Fortschritt der längste). Auf der Karte führt von der Verzweigung aus je eine Linie in jeden Strang.

**Unterwegs:** Im Puzzle auf **Auf Karte zeigen** klicken. Die Schritte erscheinen nummeriert und mit einer Linie verbunden. Karte und Liste zeigen dann nur noch die Hinweise dieses Puzzles und die mit ihnen verknüpften Orte; die übrigen Filter ruhen. **Puzzle schließen** (in der Seitenleiste oder in der Leiste unten) zeigt wieder alles. In der Leiste unten mit ← und → von Schritt zu Schritt springen und erledigte Schritte abhaken; ein Klick auf die Nummer öffnet den Hinweis. Dein Fortschritt gehört nur dir.

**Spoiler-Schutz:** Auf der Puzzle-Seite einschalten. Dann sind spätere Schritte verdeckt, bis du den aktuellen abhakst oder sie einzeln aufdeckst.

## Suchen und Filtern

- **Suche** in der Seitenleiste: findet Titel, Beschreibungen, Waffen, Fahrzeuge und Codes.
- **Alles / Loot / Orte / Hinweise:** welche Pin-Arten gezeigt werden.
- **Loottypen**, **Hinweise** und **Ort-Kategorien:** einzeln an- und abwählen. Unter „Alles“ zeigt eine Auswahl nur noch das Gewählte: nur „Ammu-Nation“ angeklickt → nur Ammu-Nation-Läden, keine Loot-Pins; nur „Hinweise“ → nur Hinweise; „Hinweise“ und „Autos“ → beides. Orte mit Beute zählen bei den Loottypen mit: „Schmuck“ zeigt auch den Juwelier, bei dem es Schmuck gibt. Ist nichts gewählt, wird alles gezeigt.
- **Easteregg:** Der Filter-Chip zeigt nur Eastereggs. Sonst erscheinen sie ganz normal mit ihrem Ei-Symbol in Karte und Liste.
- **Ersteller:** nur eigene Einträge („Meine“) oder die einer bestimmten Person zeigen. Bei Waffen und Fahrzeugen zählen auch Einträge, die die Person bearbeitet hat.
- **Nur im Kartenausschnitt:** Liste auf den sichtbaren Bereich beschränken.
- **Nach dem Anlegen** eines neuen Pins werden Suche und Filter automatisch zurückgesetzt (auch eine auf der Karte gezeigte Puzzle-Ansicht wird geschlossen), damit der neue Pin sicher zu sehen ist.
- **Fundort (Waffen und Fahrzeuge):** „Mit Fundort“ zeigt nur, was schon irgendwo gefunden wurde, „Von mir gefunden“ nur das, wofür du selbst einen Pin eingetragen hast, „Alle“ den ganzen Katalog. Standard: für Gäste „Mit Fundort“, angemeldet „Von mir gefunden“. Als Fund zählen Loot-Pins und Orte (auch Ammu-Nation mit exklusiven Waffen und Hinweise mit Ort), nicht aber Puzzle-Belohnungen und Hinweise ohne festen Ort.

Die Schaltfläche zwischen **+** und **−** zeigt die ganze Karte zentriert. Am Handy gibt es keine Zoom-Knöpfe (mit zwei Fingern zoomen); Ebenen und „Ganze Karte“ sitzen dort oben rechts unter dem Menü.

**Am Handy** ist die Liste eine Leiste am unteren Rand: Eingeklappt sieht man nur das Suchfeld. Tippen ins Suchfeld oder auf den Griff klappt sie auf, am Griff nach unten wischen klappt sie wieder zu. Karte, Waffen, Fahrzeuge und Puzzle erreichst du über das Menü ☰ oben links.

**Kartenebenen** (Symbol über den Zoom-Knöpfen): Ortsnamen ein/aus und, falls die Karte sie hat, **Schärfere Zoomstufen 7–8**. Diese Stufen sind per KI aus den Originalkacheln hochgerechnet und daher experimentell; ausgeschaltet zeigt die Karte bei starkem Zoom wie früher die vergrößerten Originalbilder. Beide Einstellungen werden im Browser gemerkt.

**Ortsnamen:** Wie bei Kartendiensten stehen weit herausgezoomt die Regionen (Counties), großen Städte und Meere auf der Karte. Beim Hineinzoomen kommen Orte, Buchten, dann Stadtteile, Inseln, kleine Gewässer und Wahrzeichen dazu, die Regionen verschwinden. Überlappen sich Namen, bleibt der wichtigere stehen. Ein- und ausschalten lassen sie sich über das **Ebenen-Symbol** unten rechts über den Zoom-Knöpfen (am Handy oben rechts).

Ein Klick auf einen Pin öffnet seine Details in einem Fenster über der Karte; Esc oder das × schließt es. Am Computer lässt sich das Fenster an der Titelleiste verschieben, ein Doppelklick auf die Titelleiste setzt es zurück in die Mitte. Jeder Pin hat eine eigene Adresse; „Link kopieren“ im Pin teilt genau diesen Ort.
