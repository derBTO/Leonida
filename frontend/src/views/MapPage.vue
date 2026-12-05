<script setup lang="ts">
import { Check, Crosshair, Landmark, MapPin, Search, X } from 'lucide-vue-next'
import { computed, onActivated, onBeforeUnmount, onDeactivated, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../api/client'
import type { Pin, PinIndexItem, PinKind } from '../api/types'
import PinDetail from '../components/PinDetail.vue'
import PinEditor from '../components/PinEditor.vue'
import Sidebar from '../components/Sidebar.vue'
import TrailBar from '../components/TrailBar.vue'
import LeonidaMap from '../map/LeonidaMap.vue'
import { usePins } from '../stores/pins'
import { useSession } from '../stores/session'
import { useTrails } from '../stores/trails'
import { useUi } from '../stores/ui'

const route = useRoute()
const router = useRouter()
const pins = usePins()
const session = useSession()
const ui = useUi()
const trails = useTrails()
const mapRef = ref<InstanceType<typeof LeonidaMap> | null>(null)
// Die Kartenseite bleibt im Hintergrund erhalten (KeepAlive): nur /pin/<id> wählt einen Pin,
// nicht die :id anderer Seiten (z. B. /puzzle/1). Dialoge nur zeigen, solange die Seite aktiv ist.
const active = ref(true)
onActivated(() => (active.value = true))
onDeactivated(() => (active.value = false))
const selectedId = computed(() => (active.value && route.name === 'pin' ? Number(route.params.id) : null))
const menu = ref<{ x: number; y: number; clientX: number; clientY: number } | null>(null)
/** Setzen mit Fadenkreuz (über „Neu“ im Menü); Wert = Art des neuen Pins */
const placing = ref<PinKind | null>(null)
const KIND_NOUN: Record<PinKind, string> = { loot: 'Loot-Pin', poi: 'Ort', hint: 'Hinweis' }
const moving = ref<PinIndexItem | null>(null)
const moveTarget = ref<{ x: number; y: number } | null>(null)
const detailKey = ref(0)
/** Neuer Pin für einen Schritt im Puzzle-Editor (Fadenkreuz, danach zurück in den Editor) */
const stepPlacing = computed(() => !!trails.draft && !trails.draft.resume)
function backToTrail() {
  if (!trails.draft) return
  trails.draft.resume = true
  ui.pinEditor = null
  router.push(trails.draft.returnPath)
}
/** Neuer Ort aus dem Hinweis-Editor heraus: Hinweis ist geparkt, Fadenkreuz, danach zurück mit verknüpftem Ort */
const placePlacing = computed(() => !!ui.hintDraft && !ui.pinEditor)
function backToHint(placeId?: number) {
  const d = ui.hintDraft
  if (!d) return
  const form = JSON.parse(d.form)
  if (placeId) form.place_pin_id = placeId
  ui.hintDraft = null
  ui.pinEditor = { ...d.editor, draft: { form: JSON.stringify(form), initial: d.initial } }
}
function confirmPlacePlacing() {
  const c = mapRef.value!.center()
  const title = ui.hintDraft?.placeTitle ?? ''
  openEditor(null, c.x, c.y, 'poi')
  if (ui.pinEditor) Object.assign(ui.pinEditor, { title, lockKind: true })
}
/** Jedes neu geöffnete Formular bekommt eine frische Komponente (Ort → Hinweis wäre sonst beides „new“) */
const editorSeq = ref(0)
watch(() => ui.pinEditor, () => editorSeq.value++)

/** roaming: Hinweis ohne festen Ort (Haken im Editor schon gesetzt) */
function confirmStepPlacing(roaming = false) {
  const c = mapRef.value?.center() ?? { x: 0, y: 0 }
  openEditor(null, c.x, c.y, 'hint', roaming)
  // Puzzle-Schritte zeigen immer auf einen Hinweis
  if (ui.pinEditor) Object.assign(ui.pinEditor, { title: trails.draftStep?.title ?? '', lockKind: true })
}

/** Puzzle-Schritt „Hinweis ohne Ort“: kein Fadenkreuz, gleich den Editor mit gesetztem Haken öffnen */
watch(() => stepPlacing.value && trails.draft?.roaming, (roaming) => {
  if (roaming && !ui.pinEditor) confirmStepPlacing(true)
}, { immediate: true })
/** Editor geschlossen: beim ortlosen Puzzle-Hinweis zurück ins Puzzle statt zum Fadenkreuz */
function closeEditor() {
  ui.pinEditor = null
  if (stepPlacing.value && trails.draft?.roaming) backToTrail()
}

onMounted(() => {
  pins.fetchAll().catch(ui.error)
  trails.restore()
})

/** /?spur=<id>: Puzzle aktivieren und Ausschnitt anpassen (z. B. von der Puzzleseite; Parametername bleibt für alte Links). */
watch(() => route.query.spur, async (id) => {
  if (!id) return
  try {
    await trails.activate(Number(id), route.query.schritt ? Number(route.query.schritt) : undefined)
    trails.fitRequest++
  } catch (e) {
    ui.error(e)
  }
  router.replace({ path: route.path, query: {} })
}, { immediate: true })

/** Pin auswählen: Karte zentrieren und Detailansicht öffnen (eigene URL /pin/<id>). */
function select(id: number) {
  router.push(`/pin/${id}`)
}
watch([selectedId, () => pins.loaded], ([id, loaded]) => {
  if (!id || !loaded) return
  const p = pins.byId.get(id)
  if (p) {
    if (p.x !== null && p.y !== null) mapRef.value?.flyTo(p.x, p.y)
  } else ui.error('Diesen Pin gibt es nicht (mehr).')
}, { immediate: true })

function closeDetail() {
  router.push('/')
}

/** Editor öffnen; ohne Position gilt die Kartenmitte (z. B. wenn ein ortloser Hinweis einen Ort bekommt) */
function openEditor(pinId: number | null, x?: number, y?: number, kind: PinKind = 'loot', roaming = false) {
  if (!session.canEdit) {
    if (!session.loggedIn) ui.loginOpen = true
    else ui.passwordOpen = true
    return
  }
  menu.value = null
  const c = x === undefined || y === undefined ? (mapRef.value?.center() ?? { x: 0, y: 0 }) : { x, y }
  ui.pinEditor = { pinId, x: c.x, y: c.y, kind, roaming }
}

function onSaved(pin: Pin) {
  ui.pinEditor = null
  if (ui.hintDraft && pin.kind === 'poi') return backToHint(pin.id)
  if (stepPlacing.value && trails.draftStep) {
    trails.draftStep.pin_id = pin.id
    return backToTrail()
  }
  detailKey.value++
  if (selectedId.value !== pin.id) router.push(`/pin/${pin.id}`)
}

/** „Neu“ aus dem Menü: Fadenkreuz in der Kartenmitte, „Hier setzen“ öffnet den Editor */
watch(() => ui.newPin?.n, () => {
  const req = ui.newPin
  if (!req) return
  if (!session.canEdit) return openEditor(null)
  menu.value = null
  // Hinweis ohne festen Ort: kein Fadenkreuz, direkt in den Editor
  if (req.kind === 'roaming') return openEditor(null, undefined, undefined, 'hint', true)
  moving.value = null
  router.push('/')
  if (window.innerWidth <= 760) ui.toggleSidebar(false)
  placing.value = req.kind
})
function confirmPlacing() {
  const c = mapRef.value!.center()
  const kind = placing.value ?? 'loot'
  placing.value = null
  openEditor(null, c.x, c.y, kind)
}

function startMove(pin: Pin) {
  moving.value = pins.byId.get(pin.id) ?? null
  moveTarget.value = null
  ui.toast('Marker an die neue Position ziehen, dann speichern.')
}
async function saveMove() {
  if (!moving.value || !moveTarget.value) {
    moving.value = null
    return
  }
  try {
    await api.patch(`/api/pins/${moving.value.id}/position`, moveTarget.value)
    await pins.refresh()
    detailKey.value++
    ui.toast('Position gespeichert.', 'ok')
  } catch (e) {
    ui.error(e)
  }
  moving.value = null
}

function onKey(e: KeyboardEvent) {
  if (e.key === 'Escape') {
    menu.value = null
    placing.value = null
  }
}
document.addEventListener('keydown', onKey)
onBeforeUnmount(() => document.removeEventListener('keydown', onKey))

async function copyCoords() {
  if (!menu.value) return
  await navigator.clipboard?.writeText(`${menu.value.x.toFixed(1)}, ${menu.value.y.toFixed(1)}`).catch(() => {})
  menu.value = null
  ui.toast('Koordinaten kopiert.')
}
watch(() => ui.sidebarOpen, () => window.setTimeout(() => mapRef.value?.invalidate(), 300))
</script>

<template>
  <div class="map-page" :class="{ placing }">
    <LeonidaMap ref="mapRef" :selected-id="selectedId" :moving-pin="moving" @select="select" @context="menu = $event" @moved="moveTarget = $event" @click="menu = null" />
    <Sidebar :selected-id="selectedId" @select="select" />
    <PinDetail v-if="selectedId && !moving && !ui.pinEditor && !stepPlacing && !placePlacing" :pin-id="selectedId" :reload-key="detailKey" @close="closeDetail" @edit="openEditor($event)" @move="startMove" @deleted="closeDetail" />

    <div v-if="menu" class="ctx panel" :style="{ left: `${menu.clientX}px`, top: `${menu.clientY}px` }" @mouseleave="menu = null">
      <button type="button" @click="openEditor(null, menu.x, menu.y)"><MapPin :size="15" /> Neuer Loot-Pin hier</button>
      <button type="button" @click="openEditor(null, menu.x, menu.y, 'poi')"><Landmark :size="15" /> Neuer Ort (POI) hier</button>
      <button type="button" @click="openEditor(null, menu.x, menu.y, 'hint')"><Search :size="15" /> Neuer Hinweis hier</button>
      <button type="button" @click="copyCoords"><Crosshair :size="15" /> Koordinaten kopieren</button>
      <div class="faint small">x {{ menu.x.toFixed(1) }} · y {{ menu.y.toFixed(1) }}</div>
    </div>

    <template v-if="placePlacing">
      <div class="crosshair" aria-hidden="true"><Crosshair :size="44" /></div>
      <div class="bar panel">
        <span>Neuen Ort{{ ui.hintDraft?.placeTitle ? ` „${ui.hintDraft.placeTitle}“` : '' }} für den Hinweis unter das Fadenkreuz schieben</span>
        <button class="btn" type="button" @click="backToHint()"><X :size="16" /> Zurück zum Hinweis</button>
        <button class="btn primary" type="button" @click="confirmPlacePlacing"><Check :size="16" /> Hier setzen</button>
      </div>
    </template>
    <template v-else-if="stepPlacing && !ui.pinEditor">
      <div class="crosshair" aria-hidden="true"><Crosshair :size="44" /></div>
      <div class="bar panel">
        <span>Ort für Schritt „{{ trails.draftStep?.title }}“ unter das Fadenkreuz schieben</span>
        <button class="btn" type="button" @click="backToTrail"><X :size="16" /> Zurück zum Puzzle</button>
        <button class="btn primary" type="button" @click="confirmStepPlacing()"><Check :size="16" /> Hier setzen</button>
      </div>
    </template>
    <template v-else-if="placing">
      <div class="crosshair" aria-hidden="true"><Crosshair :size="44" /></div>
      <div class="bar panel">
        <span>Neuer {{ KIND_NOUN[placing] }}: Karte unter das Fadenkreuz schieben</span>
        <button class="btn" type="button" @click="placing = null"><X :size="16" /> Abbrechen</button>
        <button class="btn primary" type="button" @click="confirmPlacing"><Check :size="16" /> Hier setzen</button>
      </div>
    </template>
    <div v-else-if="moving" class="bar panel">
      <span>„{{ moving.t }}“ verschieben</span>
      <button class="btn" type="button" @click="moving = null">Abbrechen</button>
      <button class="btn primary" type="button" :disabled="!moveTarget" @click="saveMove">Position speichern</button>
    </div>

    <TrailBar v-if="trails.active && !placing && !moving && !stepPlacing && !placePlacing" />
    <PinEditor v-if="active && ui.pinEditor" :key="editorSeq" :pin-id="ui.pinEditor.pinId" :x="ui.pinEditor.x" :y="ui.pinEditor.y" :kind="ui.pinEditor.kind" :title="ui.pinEditor.title" :lock-kind="ui.pinEditor.lockKind" :draft="ui.pinEditor.draft" :roaming="ui.pinEditor.roaming" @close="closeEditor" @saved="onSaved" />
  </div>
</template>

<style scoped>
.map-page { position: fixed; inset: 0; }
.ctx { position: fixed; z-index: 1500; min-width: 200px; padding: 4px; display: flex; flex-direction: column; transform: translate(4px, 4px); }
.ctx button { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border: 0; background: none; border-radius: 6px; cursor: pointer; text-align: left; }
.ctx button:hover { background: var(--panel-hover); }
.ctx .small { padding: 4px 10px 6px; font-size: 11.5px; }
.crosshair { position: absolute; z-index: 950; left: 50%; top: 50%; transform: translate(-50%, -50%); color: var(--orange); pointer-events: none; filter: drop-shadow(0 0 6px rgba(0, 0, 0, 0.8)); }
.bar { position: absolute; z-index: 960; left: 50%; bottom: calc(24px + var(--safe-b)); transform: translateX(-50%); display: flex; align-items: center; gap: 10px; padding: 10px 12px; flex-wrap: wrap; justify-content: center; max-width: calc(100vw - 24px); }
@media (max-width: 760px) {
  /* über der eingeklappten Seitenleiste und der Quellenzeile */
  .bar { bottom: calc(var(--sheet-peek) + 30px + var(--safe-b)); width: calc(100vw - 24px); }
  .bar span { width: 100%; text-align: center; }
}
</style>
