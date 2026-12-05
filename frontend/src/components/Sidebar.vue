<script setup lang="ts">
import { ChevronDown, ChevronLeft, Globe, Search, X } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import type { LootFilter } from '../lib/pinFilter'
import type { PinIndexItem, PoiType } from '../api/types'
import { LOOT, LOOT_ORDER, NO_LOOT_COLOR, ringGradient, sortLoot } from '../lib/lootTypes'
import { EGG } from '../lib/easteregg'
import { HINT } from '../lib/hint'
import AuthorSelect from './AuthorSelect.vue'
import { POI, POI_ORDER, poiStyle } from '../lib/poiTypes'
import type { KindMode } from '../lib/pinFilter'
import { usePins } from '../stores/pins'
import { useTrails } from '../stores/trails'
import { useUi } from '../stores/ui'

defineProps<{ selectedId: number | null }>()
const emit = defineEmits<{ select: [number] }>()
const pins = usePins()
const trails = useTrails()
const ui = useUi()
const f = pins.filter

function toggle(t: LootFilter) {
  f.loot = f.loot.includes(t) ? f.loot.filter((x) => x !== t) : [...f.loot, t]
}
function togglePoi(t: PoiType) {
  f.poi = f.poi.includes(t) ? f.poi.filter((x) => x !== t) : [...f.poi, t]
}
const poiOpen = ref(f.poi.length > 0)
const modes: [KindMode, string][] = [['both', 'Alles'], ['loot', 'Loot'], ['poi', 'Orte'], ['hint', 'Hinweise']]
const poiCounts = computed(() => {
  const c = new Map<string, number>()
  for (const p of pins.items) if (p.k === 'poi' && p.p) c.set(p.p, (c.get(p.p) ?? 0) + 1)
  return c
})
const eggCount = computed(() => pins.items.filter((p) => p.e).length)
const subKind = (p: PinIndexItem) =>
  p.k === 'hint' ? [p.x === null ? 'Hinweis · überall' : 'Hinweis', ...(p.c.length ? [`${p.c.length} Code${p.c.length > 1 ? 's' : ''}`] : [])].join(' · ') : p.k === 'poi' ? [POI[p.p ?? 'poi'].label, ...sortLoot(p.l).map((t) => LOOT[t].label)].join(' · ') : sortLoot(p.l).map((t) => LOOT[t].label).join(' · ') || 'Ohne Loottyp'
const sub = (p: PinIndexItem) => (p.e ? `Easteregg · ${subKind(p)}` : subKind(p))

/** Handy: Tippen ins Suchfeld klappt die Liste auf; am Griff nach oben/unten wischen klappt auf/zu */
const phone = () => window.innerWidth <= 760
function openOnPhone() {
  if (phone() && !ui.sidebarOpen) ui.toggleSidebar(true)
}
let gripY: number | null = null
let gripSwiped = false
function gripDown(e: PointerEvent) {
  gripY = e.clientY
  gripSwiped = false
}
function gripUp(e: PointerEvent) {
  if (gripY === null) return
  const dy = e.clientY - gripY
  gripY = null
  if (Math.abs(dy) > 24) {
    gripSwiped = true
    ui.toggleSidebar(dy < 0)
    // der folgende click soll nicht noch einmal umschalten
    window.setTimeout(() => (gripSwiped = false), 350)
  }
}

// Virtuelle Liste: nur sichtbare Zeilen rendern, damit auch tausende Pins flüssig bleiben.
const ROW = 52
const scroller = ref<HTMLElement | null>(null)
const scrollTop = ref(0)
const viewport = ref(600)
const range = computed(() => {
  const start = Math.max(0, Math.floor(scrollTop.value / ROW) - 6)
  const end = Math.min(pins.listed.length, start + Math.ceil(viewport.value / ROW) + 12)
  return { start, end }
})
const rows = computed(() => pins.listed.slice(range.value.start, range.value.end))
function onScroll() {
  scrollTop.value = scroller.value?.scrollTop ?? 0
  viewport.value = scroller.value?.clientHeight ?? 600
}
const filtersActive = computed(() => f.q !== '' || f.loot.length > 0 || f.poi.length > 0 || f.mode !== 'both' || !f.showGone || !!f.hints || f.author != null || (f.eggs ?? 'show') !== 'show')
</script>

<template>
  <aside class="sidebar panel" :class="{ closed: !ui.sidebarOpen }" aria-label="Pins">
    <!-- Handy: Griff zum Auf- und Zuklappen der Liste (Tippen oder Ziehen) -->
    <button type="button" class="grip" :aria-label="ui.sidebarOpen ? 'Liste einklappen' : 'Liste ausklappen'" :aria-expanded="ui.sidebarOpen"
      @click="!gripSwiped && ui.toggleSidebar()" @pointerdown="gripDown" @pointerup="gripUp"><span /></button>
    <div class="top">
      <div class="search">
        <Search :size="16" class="icon" />
        <input class="input" type="search" placeholder="Suche: Titel, Waffe, Fahrzeug, Code …" v-model="f.q" aria-label="Pins durchsuchen" @focus="openOnPhone" />
        <button v-if="f.q" type="button" class="btn ghost sm icon clear" aria-label="Suche leeren" @click="f.q = ''"><X :size="14" /></button>
      </div>
      <div class="modes" role="radiogroup" aria-label="Art der Pins">
        <button v-for="[m, l] in modes" :key="m" type="button" role="radio" :aria-checked="f.mode === m" :class="{ on: f.mode === m }" @click="f.mode = m">{{ l }}</button>
      </div>
      <div v-if="f.mode === 'both' || f.mode === 'loot'" class="chips">
        <button v-for="t in LOOT_ORDER" :key="t" type="button" class="chip" :class="{ on: f.loot.includes(t) }" :style="{ '--c': LOOT[t].color }" :aria-pressed="f.loot.includes(t)" @click="toggle(t)">
          <span class="dot" />{{ LOOT[t].label }}
        </button>
        <button type="button" class="chip" :class="{ on: f.loot.includes('none') }" :style="{ '--c': NO_LOOT_COLOR }" @click="toggle('none')">
          <span class="dot" />Ohne Loottyp
        </button>
        <button v-if="f.mode === 'both'" type="button" class="chip" :class="{ on: f.hints }" :style="{ '--c': HINT.color }" :aria-pressed="!!f.hints" @click="f.hints = !f.hints">
          <span class="dot" />Hinweise
        </button>
      </div>
      <div v-if="f.mode === 'both' || f.mode === 'poi'" class="poi-group">
        <button type="button" class="poi-head" :aria-expanded="poiOpen" @click="poiOpen = !poiOpen">
          <ChevronDown :size="15" :class="{ closed: !poiOpen }" />
          Orte <span class="faint">{{ f.poi.length ? `(${f.poi.length} gewählt)` : '(alle)' }}</span>
        </button>
        <template v-if="poiOpen">
          <div class="poi-tools">
            <button type="button" class="btn ghost sm" @click="f.poi = [...POI_ORDER]">alle</button>
            <button type="button" class="btn ghost sm" @click="f.poi = []">zurücksetzen</button>
          </div>
          <div class="chips">
            <button v-for="t in POI_ORDER" :key="t" type="button" class="chip poi-chip" :class="{ on: f.poi.includes(t) }" :style="poiStyle(t)" :aria-pressed="f.poi.includes(t)" @click="togglePoi(t)">
              <span class="sq" v-html="POI[t].svg" />{{ POI[t].label }}<span v-if="poiCounts.get(t)" class="faint n">{{ poiCounts.get(t) }}</span>
            </button>
          </div>
        </template>
      </div>
      <div v-if="eggCount" class="chips">
        <button type="button" class="chip egg-chip" :class="{ on: f.eggs === 'only' }" :style="{ '--c': EGG.color }" :aria-pressed="f.eggs === 'only'" @click="f.eggs = f.eggs === 'only' ? 'show' : 'only'">
          <span class="egg-mini" v-html="EGG.svg" />Easteregg<span class="faint n">{{ eggCount }}</span>
        </button>
      </div>
      <label class="switch"><input type="checkbox" v-model="f.viewportOnly" /> Nur im Kartenausschnitt</label>
      <label v-if="f.mode === 'both' || f.mode === 'loot'" class="switch"><input type="checkbox" v-model="f.showGone" /> Nicht mehr verfügbare Loot-Pins zeigen</label>
      <AuthorSelect v-model="f.author" compact />
      <div v-if="trails.active" class="puzzle-note">
        <span>Puzzle <strong>„{{ trails.active.name }}“</strong> aktiv: Karte und Liste zeigen nur seine Hinweise und Orte.</span>
        <button type="button" class="btn sm" @click="trails.clear()"><X :size="14" /> Puzzle schließen</button>
      </div>
      <div class="count">
        <span><strong>{{ pins.listed.length }}</strong> Treffer<template v-if="pins.listed.length !== pins.items.length"> von {{ pins.items.length }}</template></span>
        <button v-if="filtersActive" type="button" class="btn ghost sm" @click="pins.resetFilter()">Filter zurücksetzen</button>
      </div>
    </div>
    <div ref="scroller" class="list scroll" @scroll.passive="onScroll">
      <div v-if="!pins.loaded" class="empty pad">Lade Pins …</div>
      <div v-else-if="!pins.listed.length" class="empty pad">Keine Pins gefunden.</div>
      <div :style="{ height: `${pins.listed.length * ROW}px`, position: 'relative' }">
        <button
          v-for="(p, i) in rows" :key="p.id" type="button" class="row" :class="{ active: p.id === selectedId, gone: p.s === 'gone' }"
          :style="{ top: `${(range.start + i) * ROW}px` }" @click="emit('select', p.id)"
        >
          <span v-if="p.e" class="egg-row" :style="{ '--c': EGG.color }" v-html="EGG.svg" />
          <span v-else-if="p.k === 'hint' && p.x === null" class="hint-icon roaming" :style="{ '--c': HINT.color }" title="Kein fester Ort – kann überall auftauchen"><Globe :size="15" /></span>
          <span v-else-if="p.k === 'hint'" class="hint-icon" :style="{ '--c': HINT.color }" v-html="HINT.svg" />
          <span v-else-if="p.k === 'poi' && p.l.length" class="ring place-ring" :style="{ background: ringGradient(sortLoot(p.l)) }"><span><span class="sq" :style="poiStyle(p.p ?? 'poi')" v-html="POI[p.p ?? 'poi'].svg" /></span></span>
          <span v-else-if="p.k === 'poi'" class="sq big" :style="poiStyle(p.p ?? 'poi')" v-html="POI[p.p ?? 'poi'].svg" />
          <span v-else class="ring" :style="{ background: ringGradient(sortLoot(p.l)) }"><span /></span>
          <span class="text">
            <span class="name">{{ p.t }}</span>
            <span class="sub">{{ sub(p) }}</span>
          </span>
        </button>
      </div>
    </div>
    <button type="button" class="collapse panel" :aria-label="ui.sidebarOpen ? 'Seitenleiste einklappen' : 'Seitenleiste ausklappen'" @click="ui.toggleSidebar()">
      <ChevronLeft :size="18" :class="{ flip: !ui.sidebarOpen }" />
    </button>
  </aside>
</template>

<style scoped>
.sidebar { position: absolute; z-index: 850; top: calc(var(--header-h) + 16px); left: 12px; bottom: 12px; width: var(--sidebar-w); display: flex; flex-direction: column; transition: transform 0.25s ease; }
.sidebar.closed { transform: translateX(calc(-100% - 12px)); }
.top { padding: 12px 12px 8px; border-bottom: 1px solid var(--line); display: flex; flex-direction: column; gap: 9px; }
.search { position: relative; }
.search .icon { position: absolute; left: 10px; top: 11px; color: var(--faint); }
.search .input { padding-left: 32px; padding-right: 34px; }
.search .clear { position: absolute; right: 4px; top: 4px; }
.chips { display: flex; flex-wrap: wrap; gap: 5px; }
.chip { height: 26px; font-size: 12.5px; padding: 0 9px; }
.modes { display: grid; grid-template-columns: repeat(4, 1fr); background: rgba(0,0,0,0.25); border: 1px solid var(--line-strong); border-radius: var(--radius-sm); padding: 2px; }
.modes button { border: 0; background: none; height: 28px; font-size: 13px; border-radius: 6px; cursor: pointer; font-family: var(--font-display); font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: var(--muted); }
.modes button.on { background: rgba(255,255,255,0.1); color: var(--text); box-shadow: inset 0 -2px 0 var(--pink); }
.poi-group { display: flex; flex-direction: column; gap: 6px; }
.poi-head { display: flex; align-items: center; gap: 6px; border: 0; background: none; padding: 0; cursor: pointer; font-family: var(--font-display); font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: var(--muted); }
.poi-head .closed { transform: rotate(-90deg); }
.poi-tools { display: flex; gap: 4px; }
.poi-tools .btn { height: 24px; font-size: 12px; }
.poi-group .chips { max-height: 190px; overflow-y: auto; }
.poi-chip .n { font-size: 11px; }
.puzzle-note { display: flex; flex-direction: column; gap: 6px; align-items: flex-start; margin: 10px 0 0; padding: 8px 10px; border-radius: 8px; border: 1px solid var(--pink); background: rgba(255, 61, 139, 0.08); font-size: 13px; }
.sq { display: inline-flex; align-items: center; justify-content: center; width: 16px; height: 16px; border-radius: 4px; background: var(--c); color: var(--fg, #fff); flex: none; }
.sq :deep(svg) { width: 11px; height: 11px; }
.sq.big { width: 22px; height: 22px; border-radius: 5px; }
.sq.big :deep(svg) { width: 14px; height: 14px; }
.switch { display: flex; align-items: center; gap: 8px; color: var(--muted); font-size: 13px; cursor: pointer; }
.switch input { accent-color: var(--pink); }
.count { display: flex; align-items: center; justify-content: space-between; font-size: 13px; color: var(--muted); min-height: 30px; }
.count strong { color: var(--text); }
.list { flex: 1; position: relative; }
.pad { padding: 16px; }
.row { position: absolute; left: 0; right: 0; height: 52px; display: flex; align-items: center; gap: 10px; padding: 0 12px; border: 0; background: none; text-align: left; cursor: pointer; border-bottom: 1px solid rgba(255,255,255,0.04); }
.row:hover { background: var(--panel-hover); }
.row.active { background: linear-gradient(90deg, rgba(255, 61, 139, 0.18), transparent); }
.row.gone { opacity: 0.5; }
.select-row { display: flex; align-items: center; gap: 8px; color: var(--muted); font-size: 13.5px; }
.select-row select { height: 30px; flex: 1; padding: 0 8px; }
.egg-mini { display: inline-flex; color: var(--c); margin-right: 5px; }
.egg-chip .n { margin-left: 6px; }
.egg-mini :deep(svg) { width: 16px; height: 16px; }
.egg-mini :deep(img) { height: 16px; width: auto; display: block; }
.egg-row { width: 22px; height: 22px; flex: none; display: flex; align-items: center; justify-content: center; color: var(--c); border: 1.5px solid var(--c); border-radius: 50% 50% 50% 50% / 58% 58% 42% 42%; background: #1a2a0c; }
.egg-row :deep(svg) { width: 13px; height: 13px; }
.egg-row:has(img) { border: 0; background: none; border-radius: 0; }
.egg-row :deep(img) { height: 22px; width: auto; display: block; }
.hint-icon { width: 16px; height: 16px; margin: 3px; flex: none; display: flex; align-items: center; justify-content: center; transform: rotate(45deg); border: 1.5px solid var(--c); border-radius: 3px; color: var(--c); background: #0d2a28; }
.hint-icon :deep(svg) { width: 10px; height: 10px; transform: rotate(-45deg); }
.hint-icon.roaming { transform: none; border-radius: 50%; width: 20px; height: 20px; margin: 1px; }
.hint-icon.roaming :deep(svg) { width: 13px; height: 13px; transform: none; }
.ring { width: 22px; height: 22px; border-radius: 50%; padding: 3px; flex: none; }
.ring > span { display: block; width: 100%; height: 100%; border-radius: 50%; background: var(--panel-solid); }
.ring.place-ring { width: 26px; height: 26px; margin: -2px; padding: 2.5px; }
.ring.place-ring > span { display: flex; align-items: center; justify-content: center; }
.text { display: flex; flex-direction: column; min-width: 0; }
.name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 500; }
.sub { font-size: 12px; color: var(--faint); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.collapse { position: absolute; top: 12px; right: -44px; width: 34px; height: 34px; border: 0; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--text); }
.flip { transform: rotate(180deg); }
.grip { display: none; }
@media (max-width: 760px) {
  /* Bottom Sheet: eingeklappt bleiben Griff und Suchfeld sichtbar, über der Home-Leiste */
  .sidebar {
    top: auto; left: 0; right: 0; bottom: 0; width: auto; height: min(64dvh, 600px);
    border-radius: 16px 16px 0 0; padding-bottom: var(--safe-b); padding-left: var(--safe-l); padding-right: var(--safe-r);
  }
  .sidebar.closed { transform: translateY(calc(100% - var(--sheet-peek) - var(--safe-b))); }
  .collapse { display: none; }
  .grip { display: flex; align-items: center; justify-content: center; flex: none; height: 22px; border: 0; background: none; cursor: grab; touch-action: none; padding: 0; }
  .grip span { width: 42px; height: 5px; border-radius: 3px; background: var(--line-strong); }
  .top { padding-top: 2px; }
  .search .input { height: 42px; font-size: 16px; }
  .search .icon { top: 13px; }
  .search .clear { top: 6px; }
}
/* eigene Icons (Bild statt Symbol): Rahmen ist im Bild, kein Farbquadrat */
.sq:has(img) { background: none; border-radius: 0; }
.sq :deep(img) { width: 100%; height: 100%; display: block; }
</style>
