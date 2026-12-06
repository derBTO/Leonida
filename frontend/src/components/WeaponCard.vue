<script setup lang="ts">
import { RouterLink } from 'vue-router'
import ModIcons from './ModIcons.vue'
import type { Weapon } from '../api/types'
import LegendaryStar from './LegendaryStar.vue'
import MediaImage from './MediaImage.vue'
import SourceLink from './SourceLink.vue'
import StatBar from './StatBar.vue'

/** Waffenkarte: 1. Name, 2. großes Bild, 3. Eigenschaften, 4. Werte. */
defineProps<{ weapon: Weapon }>()
const name = (v: { name: string } | null) => v?.name ?? '–'
</script>

<template>
  <article class="card">
    <h1 class="title" :class="{ 'legendary-name': weapon.is_legendary }">{{ weapon.name }}<LegendaryStar v-if="weapon.is_legendary" :size="26" /></h1>
    <div class="subtitle">{{ [weapon.weapon_type?.name, weapon.fire_mode?.name].filter(Boolean).join(' · ') || 'Typ unbekannt' }}</div>
    <div class="image"><MediaImage :media="weapon.image" :alt="weapon.name" /></div>
    <dl class="props">
      <div><dt>Waffentyp</dt><dd>{{ name(weapon.weapon_type) }}</dd></div>
      <div><dt>Art</dt><dd>{{ name(weapon.fire_mode) }}</dd></div>
      <div><dt>Marke</dt><dd>{{ name(weapon.brand) }}</dd></div>
      <div><dt>Kaliber</dt><dd>{{ name(weapon.caliber) }}</dd></div>
      <div><dt>Magazin</dt><dd>{{ weapon.magazine_size ?? '–' }}</dd></div>
      <div><dt>Legendär / Unique</dt><dd>{{ weapon.is_legendary === null ? '–' : weapon.is_legendary ? 'Ja' : 'Nein' }}</dd></div>
      <div v-if="weapon.base" class="wide"><dt>Basismodell</dt><dd><RouterLink :to="`/waffen/${weapon.base.id}`">{{ weapon.base.name }}</RouterLink></dd></div>
      <div v-if="weapon.variants?.length" class="wide"><dt>Varianten</dt><dd class="variants">
        <RouterLink v-for="v in weapon.variants" :key="v.id" :to="`/waffen/${v.id}`" :class="{ 'legendary-name': v.is_legendary }">{{ v.name }}<LegendaryStar v-if="v.is_legendary" :size="12" /></RouterLink>
      </dd></div>
    </dl>
    <div class="stats">
      <StatBar label="Schaden" :value="weapon.stats.damage" :base="weapon.base?.stats.damage" />
      <StatBar label="Treffgenauigkeit" :value="weapon.stats.accuracy" :base="weapon.base?.stats.accuracy" />
      <StatBar label="Handling" :value="weapon.stats.handling" :base="weapon.base?.stats.handling" />
      <StatBar label="Reichweite" :value="weapon.stats.range" :base="weapon.base?.stats.range" />
      <p v-if="weapon.base" class="legend faint"><span class="mark" /> Strich = Wert des Basismodells {{ weapon.base.name }}</p>
      <div v-if="weapon.mods?.length" class="mods-row"><span class="mods-label">Mods</span><ModIcons :mods="weapon.mods" :size="34" /></div>
    </div>
    <p v-if="weapon.notes" class="notes">{{ weapon.notes }}</p>
    <SourceLink v-if="weapon.source" :source="weapon.source" />
  </article>
</template>

<style scoped>
@import './card.css';
.props .wide { grid-column: 1 / -1; }
.variants { display: flex; flex-wrap: wrap; gap: 4px 12px; }
.variants a, .props a { display: inline-flex; align-items: center; gap: 3px; }
.mods-row { display: flex; align-items: center; gap: 14px; margin-top: 14px; padding-top: 10px; border-top: 1px solid var(--line); }
.mods-label { font-family: var(--font-display); font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; font-size: 16px; }
.legend { margin: 10px 0 0; font-size: 12.5px; display: flex; align-items: center; gap: 8px; }
.legend .mark { display: inline-block; width: 5px; height: 13px; background: #f4f2f8; border: 1.5px solid #0b0a12; border-radius: 1px; }
</style>
