<script setup lang="ts">
import { ArrowDown, ArrowUp, GitFork, Globe, MapPinPlus, Plus, Trash2, X } from 'lucide-vue-next'
import { computed, onMounted, reactive, ref } from 'vue'
import { api, ApiError } from '../api/client'
import type { Trail, VehicleSummary, WeaponSummary } from '../api/types'
import { useRoute, useRouter } from 'vue-router'
import { usePins } from '../stores/pins'
import { useTrails, type TrailDraft, type TrailDraftStep } from '../stores/trails'
import { useUi } from '../stores/ui'
import { branchLetter, draftPositions, MAX_BRANCHES, stepLabels } from '../lib/trailSteps'
import Modal from './Modal.vue'
import CatalogPicker from './CatalogPicker.vue'
import PinPicker from './PinPicker.vue'

/**
 * Puzzle anlegen/bearbeiten: Name, Beschreibung, Belohnung und geordnete Schritte (optional parallel).
 * Optional eine Verzweigung am Ende: 2–4 benannte Stränge mit eigenen Schritten.
 * form.steps bleibt immer in Server-Reihenfolge: gemeinsame Schritte, dann Strang A, B, …
 */
const props = defineProps<{ trail?: Trail | null; draft?: TrailDraft | null }>()
const emit = defineEmits<{ close: []; saved: [Trail] }>()
const ui = useUi()
const pins = usePins()
const trails = useTrails()
const route = useRoute()
const router = useRouter()
const busy = ref(false)
const errors = ref<Record<string, string[]>>({})

type StepRow = TrailDraftStep
let seq = Math.max(0, ...(props.draft?.steps.map((s) => s.key) ?? []))
const row = (o: Partial<StepRow> = {}): StepRow => ({ key: ++seq, id: null, title: '', description: '', pin_id: null, parallel: false, branch: null, ...o })

const fromTrail = () => ({
  name: props.trail?.name ?? '',
  description: props.trail?.description ?? '',
  weapons: (props.trail?.weapons ?? []) as WeaponSummary[],
  vehicles: (props.trail?.vehicles ?? []) as VehicleSummary[],
  branches: [...(props.trail?.branches ?? [])],
  steps: props.trail
    ? props.trail.steps.map((s, i, all) => row({
      id: s.id, title: s.title, description: s.description ?? '', pin_id: s.pin?.id ?? null, branch: s.branch ?? null,
      parallel: i > 0 && all[i - 1].position === s.position && all[i - 1].branch === s.branch,
    }))
    : [row(), row()],
})
const form = reactive(props.draft
  ? { name: props.draft.name, description: props.draft.description, weapons: props.draft.weapons, vehicles: props.draft.vehicles, branches: props.draft.branches ?? [], steps: props.draft.steps.map((x) => ({ ...x, branch: x.branch ?? null })) }
  : fromTrail())
// Nach dem Pin-Setzen gilt der Entwurf als ungespeicherte Änderung
const initial = props.draft ? '' : JSON.stringify(form)
const dirty = computed(() => JSON.stringify(form) !== initial)
onMounted(() => { if (!pins.loaded) pins.fetchAll().catch(ui.error) })

/** Schrittnummern wie auf dem Server, z. B. 1, 2a, 2b, A3, B3 */
const numbers = computed(() => stepLabels(draftPositions(form.steps).map((position, i) => ({ position, branch: form.steps[i].branch }))))

/** Gruppen für die Anzeige: gemeinsamer Teil, dann je Strang; i = Index in form.steps (für Fehler und Nummern) */
const indexed = (branch: number | null) => form.steps.map((s, i) => ({ s, i })).filter((x) => x.s.branch === branch)
const isFirst = (i: number) => indexed(form.steps[i].branch)[0]?.i === i
const isLast = (i: number) => indexed(form.steps[i].branch).at(-1)?.i === i

/** Erster Schritt eines Teils ist nie parallel */
function normalize() {
  for (const b of [null, ...form.branches.map((_, k) => k)]) {
    const first = indexed(b)[0]
    if (first) first.s.parallel = false
  }
}
function move(i: number, d: number) {
  const group = indexed(form.steps[i].branch)
  const k = group.findIndex((x) => x.i === i)
  const other = group[k + d]
  if (!other) return
  const s = [...form.steps]
  ;[s[i], s[other.i]] = [s[other.i], s[i]]
  form.steps = s
  normalize()
}
function remove(i: number) {
  form.steps.splice(i, 1)
  normalize()
}
/** Neuer Schritt am Ende des gemeinsamen Teils bzw. des Strangs */
function addStep(branch: number | null) {
  const group = indexed(branch)
  const at = group.length ? group[group.length - 1].i + 1 : branch == null ? 0 : form.steps.length
  form.steps.splice(at, 0, row({ branch }))
}
function addFork() {
  form.branches = ['', '']
  form.steps.push(row({ branch: 0 }), row({ branch: 1 }))
}
function addBranch() {
  if (form.branches.length >= MAX_BRANCHES) return
  form.branches.push('')
  form.steps.push(row({ branch: form.branches.length - 1 }))
}
/** Strang entfernen; bleibt nur einer übrig, werden seine Schritte Teil des gemeinsamen Wegs */
function removeBranch(b: number) {
  const filled = indexed(b).some((x) => x.s.title.trim() || x.s.pin_id)
  if (filled && !window.confirm(`Strang ${branchLetter(b)} mit seinen Schritten entfernen?`)) return
  form.steps = form.steps.filter((s) => s.branch !== b).map((s) => (s.branch != null && s.branch > b ? { ...s, branch: s.branch - 1 } : s))
  form.branches.splice(b, 1)
  if (form.branches.length === 1) {
    form.steps = form.steps.map((s) => ({ ...s, branch: null }))
    form.branches = []
  }
  normalize()
}
const err = (k: string) => errors.value[k]?.[0]

function close() {
  trails.draft = null
  emit('close')
}

/** Für diesen Schritt einen neuen Pin auf der Karte setzen; der Editor öffnet sich danach wieder. */
/** Neuen Hinweis für den Schritt anlegen: auf der Karte setzen oder ohne festen Ort (roaming) */
function placeOnMap(s: StepRow, roaming = false) {
  if (!s.title.trim()) return ui.error('Bitte zuerst beschreiben, was in diesem Schritt passiert.')
  trails.draft = {
    trailId: props.trail?.id ?? null,
    name: form.name,
    description: form.description,
    weapons: [...form.weapons],
    vehicles: [...form.vehicles],
    branches: [...form.branches],
    steps: form.steps.map((x) => ({ ...x })),
    stepKey: s.key,
    returnPath: route.path,
    resume: false,
    roaming,
  }
  router.push('/')
}

async function save() {
  busy.value = true
  errors.value = {}
  const payload = {
    name: form.name,
    description: form.description,
    weapon_ids: form.weapons.map((w) => w.id),
    vehicle_ids: form.vehicles.map((v) => v.id),
    branches: form.branches,
    steps: form.steps.map((s, i) => ({ id: s.id, title: s.title, description: s.description, pin_id: s.pin_id, parallel: !isFirst(i) && s.parallel, branch: s.branch })),
  }
  try {
    const trail = props.trail
      ? (await api.put<{ item: Trail }>(`/api/trails/${props.trail.id}`, payload)).item
      : (await api.post<{ item: Trail }>('/api/trails', payload)).item
    ui.toast(props.trail ? 'Puzzle gespeichert.' : 'Puzzle angelegt.', 'ok')
    trails.draft = null
    emit('saved', trail)
  } catch (e) {
    if (e instanceof ApiError && e.status === 422) errors.value = e.errors
    ui.error(e)
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <Modal :title="trail ? 'Puzzle bearbeiten' : 'Neues Puzzle'" width="820px" :dirty="dirty" @close="close">
    <form id="trail-form" @submit.prevent="save">
      <div class="field">
        <label for="tf-name">Name *</label>
        <input id="tf-name" class="input" v-model="form.name" maxlength="150" required placeholder="z. B. Das Erbe von Lyle" />
        <div v-if="err('name')" class="error-text">{{ err('name') }}</div>
      </div>
      <div class="field block">
        <label for="tf-desc">Beschreibung</label>
        <textarea id="tf-desc" class="input small" v-model="form.description" maxlength="20000" placeholder="Worum geht es, wie wird das Puzzle ausgelöst?" />
      </div>

      <div class="section-title">Belohnung</div>
      <div class="field">
        <div class="label">Fahrzeuge</div>
        <CatalogPicker kind="vehicles" v-model="form.vehicles" />
      </div>
      <div class="field block">
        <div class="label">Waffen</div>
        <CatalogPicker kind="weapons" v-model="form.weapons" />
      </div>

      <div class="section-title">Schritte</div>
      <p class="faint info">Jeder Schritt zeigt auf einen Hinweis. Fehlt er noch, legt „Hinweis auf Karte setzen“ ihn an – oder „Hinweis ohne Ort“ für etwas, das überall auftauchen kann; danach geht es hier weiter. „Parallel“ = gleiche Nummer wie der Schritt darüber (Reihenfolge egal). Ein Schritt ohne Hinweis ist erlaubt, z. B. „Auf Anruf warten“.</p>
      <ol class="steps">
        <li v-for="{ s, i } in indexed(null)" :key="s.key" class="step" :class="{ parallel: s.parallel && !isFirst(i) }">
          <div class="num">{{ numbers[i] }}</div>
          <div class="fields">
            <input class="input" v-model="s.title" maxlength="200" required :placeholder="isLast(i) ? 'z. B. Loot im Versteck holen' : 'Was passiert hier? z. B. Moses treffen'" :aria-label="`Schritt ${numbers[i]}: Name`" />
            <div v-if="err(`steps.${i}.title`)" class="error-text">{{ err(`steps.${i}.title`) }}</div>
            <textarea class="input small" v-model="s.description" maxlength="5000" placeholder="Beschreibung (optional)" :aria-label="`Schritt ${numbers[i]}: Beschreibung`" />
            <div class="pin-row">
              <PinPicker :id="`tf-pin-${s.key}`" v-model="s.pin_id" :kinds="['hint']" placeholder="Hinweis suchen … (optional)" class="grow" />
              <button v-if="!s.pin_id" class="btn" type="button" title="Neuen Hinweis auf der Karte setzen und hier eintragen" @click="placeOnMap(s)"><MapPinPlus :size="15" /> Hinweis auf Karte setzen</button>
              <button v-if="!s.pin_id" class="btn" type="button" title="Hinweis, der überall auftauchen kann (QR-Plakat, NPC …), anlegen und hier eintragen" @click="placeOnMap(s, true)"><Globe :size="15" /> Hinweis ohne Ort</button>
            </div>
            <div v-if="err(`steps.${i}.pin_id`)" class="error-text">{{ err(`steps.${i}.pin_id`) }}</div>
            <div v-if="err(`steps.${i}.branch`)" class="error-text">{{ err(`steps.${i}.branch`) }}</div>
            <label v-if="!isFirst(i)" class="par"><input type="checkbox" v-model="s.parallel" /> parallel zum Schritt davor</label>
          </div>
          <div class="tools">
            <button class="btn ghost sm icon" type="button" aria-label="Nach oben" :disabled="isFirst(i)" @click="move(i, -1)"><ArrowUp :size="15" /></button>
            <button class="btn ghost sm icon" type="button" aria-label="Nach unten" :disabled="isLast(i)" @click="move(i, 1)"><ArrowDown :size="15" /></button>
            <button class="btn ghost sm icon" type="button" aria-label="Schritt entfernen" @click="remove(i)"><Trash2 :size="15" /></button>
          </div>
        </li>
      </ol>
      <button class="btn" type="button" @click="addStep(null)"><Plus :size="15" /> Schritt hinzufügen</button>
      <button v-if="!form.branches.length" class="btn" type="button" title="Das Puzzle teilt sich hier, z. B. nach einer Entscheidung" @click="addFork"><GitFork :size="15" /> Verzweigung hinzufügen</button>

      <section v-if="form.branches.length" class="fork" aria-label="Verzweigung">
        <div class="section-title"><GitFork :size="15" /> Verzweigung</div>
        <p class="faint info">Nach den Schritten oben geht es je nach Entscheidung in einem der Stränge weiter. Die Stränge laufen nicht wieder zusammen; jeder Strang zählt ab der Verzweigung weiter, z. B. A3, B3.</p>
        <div v-if="err('branches')" class="error-text">{{ err('branches') }}</div>
        <div v-for="(_, b) in form.branches" :key="b" class="branch">
          <div class="branch-head">
            <span class="letter">{{ branchLetter(b) }}</span>
            <input v-model="form.branches[b]" class="input" maxlength="100" :placeholder="`Strang ${branchLetter(b)}, z. B. „Polizei rufen“`" :aria-label="`Name von Strang ${branchLetter(b)}`" />
            <button class="btn ghost sm icon" type="button" :aria-label="`Strang ${branchLetter(b)} entfernen`" :title="form.branches.length > 2 ? 'Strang entfernen' : 'Strang entfernen (der andere wird Teil des gemeinsamen Wegs)'" @click="removeBranch(b)"><X :size="15" /></button>
          </div>
          <ol class="steps">
            <li v-for="{ s, i } in indexed(b)" :key="s.key" class="step" :class="{ parallel: s.parallel && !isFirst(i) }">
              <div class="num">{{ numbers[i] }}</div>
              <div class="fields">
                <input class="input" v-model="s.title" maxlength="200" required :placeholder="isLast(i) ? 'z. B. Loot im Versteck holen' : 'Was passiert hier? z. B. Moses treffen'" :aria-label="`Schritt ${numbers[i]}: Name`" />
                <div v-if="err(`steps.${i}.title`)" class="error-text">{{ err(`steps.${i}.title`) }}</div>
                <textarea class="input small" v-model="s.description" maxlength="5000" placeholder="Beschreibung (optional)" :aria-label="`Schritt ${numbers[i]}: Beschreibung`" />
                <div class="pin-row">
                  <PinPicker :id="`tf-pin-${s.key}`" v-model="s.pin_id" :kinds="['hint']" placeholder="Hinweis suchen … (optional)" class="grow" />
                  <button v-if="!s.pin_id" class="btn" type="button" title="Neuen Hinweis auf der Karte setzen und hier eintragen" @click="placeOnMap(s)"><MapPinPlus :size="15" /> Hinweis auf Karte setzen</button>
              <button v-if="!s.pin_id" class="btn" type="button" title="Hinweis, der überall auftauchen kann (QR-Plakat, NPC …), anlegen und hier eintragen" @click="placeOnMap(s, true)"><Globe :size="15" /> Hinweis ohne Ort</button>
                </div>
                <div v-if="err(`steps.${i}.pin_id`)" class="error-text">{{ err(`steps.${i}.pin_id`) }}</div>
                <div v-if="err(`steps.${i}.branch`)" class="error-text">{{ err(`steps.${i}.branch`) }}</div>
                <label v-if="!isFirst(i)" class="par"><input type="checkbox" v-model="s.parallel" /> parallel zum Schritt davor</label>
              </div>
              <div class="tools">
                <button class="btn ghost sm icon" type="button" aria-label="Nach oben" :disabled="isFirst(i)" @click="move(i, -1)"><ArrowUp :size="15" /></button>
                <button class="btn ghost sm icon" type="button" aria-label="Nach unten" :disabled="isLast(i)" @click="move(i, 1)"><ArrowDown :size="15" /></button>
                <button class="btn ghost sm icon" type="button" aria-label="Schritt entfernen" @click="remove(i)"><Trash2 :size="15" /></button>
              </div>
        </li>
          </ol>
          <button class="btn sm" type="button" @click="addStep(b)"><Plus :size="14" /> Schritt in {{ branchLetter(b) }}</button>
        </div>
        <button v-if="form.branches.length < MAX_BRANCHES" class="btn" type="button" @click="addBranch"><Plus :size="15" /> Weiteren Strang</button>
      </section>
    </form>
    <template #footer>
      <button class="btn" type="button" @click="close">Abbrechen</button>
      <button class="btn primary" type="submit" form="trail-form" :disabled="busy">{{ busy ? 'Speichere …' : 'Speichern' }}</button>
    </template>
  </Modal>
</template>

<style scoped>
.block { margin-top: 14px; }
textarea.small { min-height: 40px; }
.info { font-size: 13px; margin: 0 0 10px; }
.label { font-family: var(--font-display); font-weight: 600; font-size: 12.5px; letter-spacing: 0.08em; text-transform: uppercase; color: var(--muted); margin-bottom: 4px; }
.steps { list-style: none; margin: 0 0 12px; padding: 0; display: flex; flex-direction: column; gap: 10px; }
.step { display: grid; grid-template-columns: 38px 1fr auto; gap: 10px; padding: 10px; border: 1px solid var(--line); border-radius: 10px; background: rgba(255,255,255,0.02); }
.step.parallel { margin-left: 28px; border-style: dashed; }
.num { min-width: 32px; padding: 0 4px; box-sizing: border-box; height: 32px; border-radius: 16px; display: flex; align-items: center; justify-content: center; background: var(--grad); color: #160b12; font-weight: 800; font-size: 13px; }
.fields { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.tools { display: flex; flex-direction: column; gap: 2px; }
.pin-row { display: flex; flex-wrap: wrap; gap: 6px; align-items: flex-start; }
.pin-row .grow { flex-basis: 220px; }
.pin-row .grow { flex: 1; min-width: 0; }
.par { display: flex; align-items: center; gap: 6px; font-size: 13px; color: var(--muted); cursor: pointer; }
.par input { accent-color: var(--pink); }
.fork { margin-top: 16px; }
.fork .section-title { display: flex; align-items: center; gap: 6px; }
.branch { border: 1px solid var(--line-strong); border-radius: 12px; padding: 10px; margin-bottom: 10px; }
.branch-head { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; }
.branch-head .input { flex: 1; }
.letter { width: 28px; height: 28px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; background: var(--pink); color: #160b12; font-weight: 800; flex: none; }
.branch .steps { margin-bottom: 8px; }
</style>
