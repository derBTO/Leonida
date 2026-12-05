<script setup lang="ts">
import { Eye, Globe, MapPin } from 'lucide-vue-next'
import type { TrailStep } from '../api/types'
import { HINT } from '../lib/hint'
import { POI } from '../lib/poiTypes'
import RichText from './RichText.vue'

/** Ein Puzzle-Schritt in der Detailansicht: Nummer (abhakbar), Titel, Beschreibung, Hinweis. */
defineProps<{ step: TrailStep; label: string; hidden: boolean; parallel: boolean }>()
const emit = defineEmits<{ toggle: []; reveal: []; show: [] }>()
const pinColor = (s: TrailStep) => (s.pin?.kind === 'hint' ? HINT.color : s.pin?.kind === 'poi' ? POI[s.pin.poi_type ?? 'poi'].color : 'var(--pink)')
const pinKind = (s: TrailStep) => (s.pin?.kind === 'hint' ? (s.pin.x === null ? 'Hinweis · überall' : 'Hinweis') : s.pin?.kind === 'poi' ? POI[s.pin.poi_type ?? 'poi'].label : 'Loot')
</script>

<template>
  <li class="step" :class="{ done: step.done, parallel }">
    <button class="num" type="button" :aria-pressed="step.done" :disabled="hidden" :title="step.done ? 'Als offen markieren' : 'Als erledigt markieren'" @click="emit('toggle')">
      {{ step.done ? '✓' : label }}
    </button>
    <div v-if="hidden" class="body covered">
      <span class="faint">Schritt {{ label }} ist verdeckt.</span>
      <button class="btn ghost sm" type="button" @click="emit('reveal')"><Eye :size="14" /> Aufdecken</button>
    </div>
    <div v-else class="body">
      <strong>{{ step.title }}</strong>
      <p v-if="step.description" class="sdesc muted"><RichText :text="step.description" /></p>
      <button v-if="step.pin" class="pin" type="button" @click="emit('show')">
        <Globe v-if="step.pin.x === null" :size="14" :style="{ color: pinColor(step) }" /><MapPin v-else :size="14" :style="{ color: pinColor(step) }" /> {{ step.pin.title }} <small class="faint">{{ pinKind(step) }}</small>
      </button>
      <span v-else class="faint small">ohne Ort</span>
    </div>
  </li>
</template>

<style scoped>
.step { display: flex; gap: 14px; padding: 10px 0; position: relative; }
.step + .step::before { content: ''; position: absolute; left: 16px; top: -10px; height: 20px; border-left: 2px dashed var(--line-strong); }
.step.parallel { margin-left: 30px; }
.step.parallel::before { left: -14px; border-left: 0; border-top: 2px dashed var(--line-strong); width: 26px; height: 0; top: 26px; }
.num { min-width: 34px; height: 34px; padding: 0 4px; flex: none; border-radius: 17px; border: 2px solid #fff; background: var(--grad); color: #160b12; font-weight: 800; cursor: pointer; }
.num:disabled { background: #3a3648; color: #fff; cursor: default; }
.step.done .num { background: #4ade80; }
.step.done .body strong { text-decoration: line-through; text-decoration-color: rgba(255,255,255,0.35); color: var(--muted); }
.body { display: flex; flex-direction: column; gap: 3px; min-width: 0; padding-top: 6px; }
.covered { flex-direction: row; align-items: center; gap: 10px; flex-wrap: wrap; }
.sdesc { margin: 0; white-space: pre-wrap; font-size: 14px; }
.pin { display: inline-flex; align-items: center; gap: 6px; align-self: flex-start; padding: 3px 8px; border: 1px solid var(--line); border-radius: 6px; background: none; cursor: pointer; font-size: 13.5px; text-align: left; }
.pin:hover { background: var(--panel-hover); }
.small { font-size: 12.5px; }
</style>
