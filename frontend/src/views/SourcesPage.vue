<script setup lang="ts">
import { onMounted, ref } from 'vue'
import type { MapManifest } from '../api/types'
import { useSession } from '../stores/session'

const session = useSession()
const manifest = ref<MapManifest | null>(null)
onMounted(async () => {
  try {
    const res = await fetch(session.meta?.map.manifest_url ?? '/map/current/manifest.json')
    if (res.ok) manifest.value = await res.json()
  } catch {
    /* ohne Karte keine Versionsangabe */
  }
})
</script>

<template>
  <div class="page">
    <article class="panel box">
      <h1>Quellen &amp; Lizenzen</h1>
      <h2>Leonida</h2>
      <p>
        Leonida ist ein Fanprojekt von BTO. Der Quellcode ist offen unter der MIT-Lizenz:
        <a href="https://github.com/derBTO/Leonida" target="_blank" rel="noopener">github.com/derBTO/Leonida</a>.
        Fehler und Ideen gerne dort als Issue. Das BTO-Logo ist von der MIT-Lizenz ausgenommen.
      </p>
      <h2>Kartenkacheln</h2>
      <p>
        Die Karte von Leonida stammt von <a href="https://map.gtadb.org" target="_blank" rel="noopener">gtadb.org</a>
        (<a href="https://github.com/rolux/gtadb.org" target="_blank" rel="noopener">GitHub</a>) und steht unter der Lizenz
        <a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener">Creative Commons Attribution 4.0 International (CC BY 4.0)</a>.
      </p>
      <p class="muted">„GTA VI Map Tiles (CC BY 4.0) — https://map.gtadb.org“ · Copyright © 2025–2026 GTADB.ORG and contributors.</p>
      <p>
        Genutzt wird die Satellitenkarte (Tile-Set <em>day</em>). Die Kacheln werden lokal ausgeliefert. Ist die Karte bei starkem Zoom
        geschärft, sind die zusätzlichen Zoomstufen (7 und 8) aus den Originalkacheln der Stufe 6 mit dem KI-Modell Real-ESRGAN
        (BSD-3-Clause) hochgerechnet; diese Stufen sind also eine Bearbeitung der Originalkacheln. Alle übrigen Stufen sind unverändert.
      </p>
      <p class="muted">Bis Version 1.6.0 stammte ein Teil der Orte (POIs) aus den Landmarken-Daten von gtadb.org (CC BY 4.0, „GTA VI Landmarks Data — https://map.gtadb.org“). Diese Orte sind entfernt; einzelne, die nachträglich bearbeitet wurden, sind als eigene Einträge geblieben.</p>
      <p v-if="manifest" class="muted">Aktueller Kartenstand: {{ manifest.version }} (gtadb.org-Commit {{ manifest.source.commit.slice(0, 7) }}).</p>
      <h2>Ortsnamen</h2>
      <p>
        Die Namen von Regionen, Städten, Stadtteilen, Inseln, Gewässern und Wahrzeichen auf der Karte richten sich nach der offiziellen
        Leonida-Karte von Rockstar Games (Poster zum Ausdrucken). Übernommen wurden nur Namen und Lage der Beschriftungen, nicht das Kartenbild;
        die Positionen wurden per Bildabgleich auf die gtadb-Karte übertragen.
      </p>
      <h2>Waffen- und Fahrzeugdaten</h2>
      <p>
        Viele Waffen und Fahrzeuge samt Werten (Schaden, Treffgenauigkeit, Geschwindigkeit, Ratings usw.) und Beschreibungen stammen aus
        <a href="https://meowdb.com/gta6/" target="_blank" rel="noopener">NiaDB (NiaMeowDB)</a>, das die Weiterverwendung mit Quellenlink erlaubt.
        Jeder übernommene Eintrag verlinkt mit „Daten von NiaDB“ auf die Seite, von der seine Daten stammen. Bilder wurden nicht übernommen.
      </p>
      <h2>Spiel</h2>
      <p>Grand Theft Auto VI, Leonida und zugehörige Namen sind Marken von Take-Two Interactive bzw. Rockstar Games. Dies ist ein privates Fanprojekt ohne Verbindung zu diesen Unternehmen.</p>
      <h2>Software</h2>
      <p>Leaflet und Leaflet.markercluster (BSD-2-Clause), Vue, Pinia, Vue Router (MIT), Lucide Icons (ISC), Inter und Barlow Condensed (SIL Open Font License), Laravel (MIT), Intervention Image (MIT).</p>
    </article>
  </div>
</template>

<style scoped>
@import './page.css';
.box { padding: 24px; max-width: 760px; }
h1 { font-size: 36px; margin-bottom: 10px; }
h2 { font-size: 20px; margin: 20px 0 6px; }
a { color: var(--orange); }
</style>
