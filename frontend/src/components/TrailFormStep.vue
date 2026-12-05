<script setup lang="ts">
import { ArrowDown, ArrowUp, Globe, MapPinPlus, Trash2 } from 'lucide-vue-next'
import type { TrailDraftStep } from '../stores/trails'
import PinPicker from './PinPicker.vue'

/**
 * Ein Schritt im Puzzle-Editor (gemeinsamer Teil, Strang oder nach der Zusammenführung).
 * Die Felder des Schritts werden direkt bearbeitet (Objekt aus form.steps).
 */
const props = defineProps<{ step: TrailDraftStep; index: number; label: string; first: boolean; last: boolean; err: (key: string) => string | undefined }>()
const emit = defineEmits<{ place: [roaming: boolean]; move: [delta: number]; remove: [] }>()
const s = props.step
</script>

<template>
  <li class="step" :class="{ parallel: s.parallel && !first }">
    <div class="num">{{ label }}</div>
    <div class="fields">
      <input class="input" v-model="s.title" maxlength="200" required :placeholder="last ? 'z. B. Loot im Versteck holen' : 'Was passiert hier? z. B. Moses treffen'" :aria-label="`Schritt ${label}: Name`" />
      <div v-if="err(`steps.${index}.title`)" class="error-text">{{ err(`steps.${index}.title`) }}</div>
      <textarea class="input small" v-model="s.description" maxlength="5000" placeholder="Beschreibung (optional)" :aria-label="`Schritt ${label}: Beschreibung`" />
      <div class="pin-row">
        <PinPicker :id="`tf-pin-${s.key}`" v-model="s.pin_id" :kinds="['hint']" placeholder="Hinweis suchen … (optional)" class="grow" />
        <button v-if="!s.pin_id" class="btn" type="button" title="Neuen Hinweis auf der Karte setzen und hier eintragen" @click="emit('place', false)"><MapPinPlus :size="15" /> Hinweis auf Karte setzen</button>
        <button v-if="!s.pin_id" class="btn" type="button" title="Hinweis, der überall auftauchen kann (QR-Plakat, NPC …), anlegen und hier eintragen" @click="emit('place', true)"><Globe :size="15" /> Hinweis ohne Ort</button>
      </div>
      <div v-if="err(`steps.${index}.pin_id`)" class="error-text">{{ err(`steps.${index}.pin_id`) }}</div>
      <div v-if="err(`steps.${index}.branch`)" class="error-text">{{ err(`steps.${index}.branch`) }}</div>
      <label v-if="!first" class="par"><input type="checkbox" v-model="s.parallel" /> parallel zum Schritt davor</label>
    </div>
    <div class="tools">
      <button class="btn ghost sm icon" type="button" aria-label="Nach oben" :disabled="first" @click="emit('move', -1)"><ArrowUp :size="15" /></button>
      <button class="btn ghost sm icon" type="button" aria-label="Nach unten" :disabled="last" @click="emit('move', 1)"><ArrowDown :size="15" /></button>
      <button class="btn ghost sm icon" type="button" aria-label="Schritt entfernen" @click="emit('remove')"><Trash2 :size="15" /></button>
    </div>
  </li>
</template>

<style scoped>
textarea.small { min-height: 40px; }
.step { display: grid; grid-template-columns: 38px 1fr auto; gap: 10px; padding: 10px; border: 1px solid var(--line); border-radius: 10px; background: rgba(255,255,255,0.02); }
.step.parallel { margin-left: 28px; border-style: dashed; }
.num { min-width: 32px; padding: 0 4px; box-sizing: border-box; height: 32px; border-radius: 16px; display: flex; align-items: center; justify-content: center; background: var(--grad); color: #160b12; font-weight: 800; font-size: 13px; }
.fields { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.tools { display: flex; flex-direction: column; gap: 2px; }
.pin-row { display: flex; flex-wrap: wrap; gap: 6px; align-items: flex-start; }
.pin-row .grow { flex: 1 1 220px; min-width: 0; }
.par { display: flex; align-items: center; gap: 6px; font-size: 13px; color: var(--muted); cursor: pointer; }
.par input { accent-color: var(--pink); }
</style>
