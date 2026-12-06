<script setup lang="ts">
import { GitFork, GitMerge, Plus, X } from 'lucide-vue-next'
import { computed, onMounted, reactive, ref } from 'vue'
import { api, ApiError } from '../api/client'
import type { Trail, VehicleSummary, WeaponSummary } from '../api/types'
import { useRoute, useRouter } from 'vue-router'
import { usePins } from '../stores/pins'
import { useTrails, type TrailDraft, type TrailDraftStep } from '../stores/trails'
import { useUi } from '../stores/ui'
import { MAX_BRANCHES, branchLetter, draftPositions, forkNumber, stepLabels } from '../lib/trailSteps'
import Modal from './Modal.vue'
import CatalogPicker from './CatalogPicker.vue'
import TrailFormStep from './TrailFormStep.vue'
import { BOOSTS, type Boost } from '../lib/boosts'
import BoostIcon from './BoostIcon.vue'

/**
 * Puzzle anlegen/bearbeiten: Name, Beschreibung, Belohnung und geordnete Schritte (optional parallel).
 * Optional eine Verzweigung am Ende: 2–4 benannte Stränge mit eigenen Schritten.
 * Danach optional wieder gemeinsame Schritte (Zusammenführung), im Formular als branch = AFTER (-1).
 * form.steps bleibt immer in Server-Reihenfolge: gemeinsame Schritte, Strang A, B, …, danach gemeinsame.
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
/** Formular-Kennung für gemeinsame Schritte nach den Strängen (an den Server als branch = null) */
const AFTER = -1
let seq = Math.max(0, ...(props.draft?.steps.map((s) => s.key) ?? []))
const row = (o: Partial<StepRow> = {}): StepRow => ({ key: ++seq, id: null, title: '', description: '', pin_id: null, parallel: false, branch: null, ...o })

const fromTrail = () => ({
  name: props.trail?.name ?? '',
  description: props.trail?.description ?? '',
  weapons: (props.trail?.weapons ?? []) as WeaponSummary[],
  boosts: [...(props.trail?.boosts ?? [])] as Boost[],
  vehicles: (props.trail?.vehicles ?? []) as VehicleSummary[],
  branches: [...(props.trail?.branches ?? [])],
  steps: props.trail
    ? props.trail.steps.map((s, i, all) => row({
      id: s.id, title: s.title, description: s.description ?? '', pin_id: s.pin?.id ?? null,
      branch: s.branch ?? (all.slice(0, i).some((x) => x.branch != null) ? AFTER : null),
      parallel: i > 0 && all[i - 1].position === s.position && all[i - 1].branch === s.branch,
    }))
    : [row(), row()],
})
const form = reactive(props.draft
  ? { name: props.draft.name, description: props.draft.description, weapons: props.draft.weapons, vehicles: props.draft.vehicles, boosts: [...(props.draft.boosts ?? [])], branches: props.draft.branches ?? [], steps: props.draft.steps.map((x) => ({ ...x, branch: x.branch ?? null })) }
  : fromTrail())
// Nach dem Pin-Setzen gilt der Entwurf als ungespeicherte Änderung
const initial = props.draft ? '' : JSON.stringify(form)
const dirty = computed(() => JSON.stringify(form) !== initial)
onMounted(() => { if (!pins.loaded) pins.fetchAll().catch(ui.error) })

/** Schrittnummern wie auf dem Server, z. B. 1, 2a, 2b, A3, B3 */
const serverBranch = (b: number | null) => (b === AFTER ? null : b)
const numbers = computed(() => {
  const steps = form.steps.map((s) => ({ ...s, branch: serverBranch(s.branch) }))
  return stepLabels(draftPositions(steps).map((position, i) => ({ position, branch: steps[i].branch })))
})

/** Gruppen für die Anzeige: gemeinsamer Teil, dann je Strang; i = Index in form.steps (für Fehler und Nummern) */
const indexed = (branch: number | null) => form.steps.map((s, i) => ({ s, i })).filter((x) => x.s.branch === branch)
const isFirst = (i: number) => indexed(form.steps[i].branch)[0]?.i === i
const isLast = (i: number) => indexed(form.steps[i].branch).at(-1)?.i === i

/** Erster Schritt eines Teils ist nie parallel */
function normalize() {
  for (const b of [null, AFTER, ...form.branches.map((_, k) => k)]) {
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
/** Stelle vor den Schritten nach der Zusammenführung (Stränge kommen davor) */
const beforeAfter = () => {
  const k = form.steps.findIndex((s) => s.branch === AFTER)
  return k < 0 ? form.steps.length : k
}
function addStep(branch: number | null) {
  const group = indexed(branch)
  const at = group.length ? group[group.length - 1].i + 1 : branch == null ? 0 : branch === AFTER ? form.steps.length : beforeAfter()
  form.steps.splice(at, 0, row({ branch }))
}
function addFork() {
  form.branches = ['', '']
  form.steps.push(row({ branch: 0 }), row({ branch: 1 }))
}
function addBranch() {
  if (form.branches.length >= MAX_BRANCHES) return
  form.branches.push('')
  form.steps.splice(beforeAfter(), 0, row({ branch: form.branches.length - 1 }))
}
/** Strang entfernen; bleibt nur einer übrig, werden seine Schritte Teil des gemeinsamen Wegs */
function removeBranch(b: number) {
  const filled = indexed(b).some((x) => x.s.title.trim() || x.s.pin_id)
  if (filled && !window.confirm(`Strang ${branchLetter(b)} mit seinen Schritten entfernen?`)) return
  form.steps = form.steps.filter((s) => s.branch !== b).map((s) => (s.branch != null && s.branch > b ? { ...s, branch: s.branch - 1 } : s))
  form.branches.splice(b, 1)
  if (form.branches.length === 1) {
    // ohne Verzweigung ist alles ein gemeinsamer Weg (auch die Schritte nach der Zusammenführung)
    form.steps = form.steps.map((s) => ({ ...s, branch: null }))
    form.branches = []
  }
  normalize()
}
const err = (k: string) => errors.value[k]?.[0]
function toggleBoost(b: Boost) {
  form.boosts = form.boosts.includes(b) ? form.boosts.filter((x) => x !== b) : BOOSTS.map((x) => x.key).filter((k) => k === b || form.boosts.includes(k))
}
/** Nummer der Verzweigung im Entwurf (gemeinsame Schritte davor + 1) */
const forkNo = computed(() => forkNumber(form.steps.map((s, i) => ({ branch: serverBranch(s.branch), position: draftPositions(form.steps.map((x) => ({ ...x, branch: serverBranch(x.branch) })))[i] }))))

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
    boosts: [...form.boosts],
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
    boosts: form.boosts,
    vehicle_ids: form.vehicles.map((v) => v.id),
    branches: form.branches,
    steps: form.steps.map((s, i) => ({ id: s.id, title: s.title, description: s.description, pin_id: s.pin_id, parallel: !isFirst(i) && s.parallel, branch: serverBranch(s.branch) })),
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
      <div class="field block">
        <div class="label">Werte-Boost</div>
        <div class="boosts">
          <button v-for="b in BOOSTS" :key="b.key" type="button" class="chip boost" :class="{ on: form.boosts.includes(b.key) }" :style="{ '--c': b.color }"
            :aria-pressed="form.boosts.includes(b.key)" @click="toggleBoost(b.key)"><BoostIcon :boost="b.key" :size="22" /> {{ b.label }}</button>
        </div>
      </div>

      <div class="section-title">Schritte</div>
      <p class="faint info">Jeder Schritt zeigt auf einen Hinweis. Fehlt er noch, legt „Hinweis auf Karte setzen“ ihn an – oder „Hinweis ohne Ort“ für etwas, das überall auftauchen kann; danach geht es hier weiter. „Parallel“ = gleiche Nummer wie der Schritt darüber (Reihenfolge egal). Ein Schritt ohne Hinweis ist erlaubt, z. B. „Auf Anruf warten“.</p>
      <ol class="steps">
        <TrailFormStep v-for="{ s, i } in indexed(null)" :key="s.key" :step="s" :index="i" :label="numbers[i]" :first="isFirst(i)" :last="isLast(i)" :err="err"
          @place="placeOnMap(s, $event)" @move="move(i, $event)" @remove="remove(i)" />
      </ol>
      <button class="btn" type="button" @click="addStep(null)"><Plus :size="15" /> Schritt hinzufügen</button>
      <button v-if="!form.branches.length" class="btn" type="button" title="Das Puzzle teilt sich hier, z. B. nach einer Entscheidung" @click="addFork"><GitFork :size="15" /> Verzweigung hinzufügen</button>

      <section v-if="form.branches.length" class="fork" aria-label="Verzweigung">
        <div class="section-title"><span class="fork-no">{{ forkNo }}</span><GitFork :size="15" /> Verzweigung</div>
        <p class="faint info">Nach den Schritten oben geht es je nach Entscheidung in einem der Stränge weiter. Die Verzweigung hat selbst eine Nummer, jeder Strang zählt ab 1 (A1, A2 … B1 …). Gibt es danach wieder etwas für alle, die Stränge unten zusammenführen; dort geht es mit der nächsten Nummer weiter.</p>
        <div v-if="err('branches')" class="error-text">{{ err('branches') }}</div>
        <div v-for="(_, b) in form.branches" :key="b" class="branch">
          <div class="branch-head">
            <span class="letter">{{ branchLetter(b) }}</span>
            <input v-model="form.branches[b]" class="input" maxlength="100" :placeholder="`Strang ${branchLetter(b)}, z. B. „Polizei rufen“`" :aria-label="`Name von Strang ${branchLetter(b)}`" />
            <button class="btn ghost sm icon" type="button" :aria-label="`Strang ${branchLetter(b)} entfernen`" :title="form.branches.length > 2 ? 'Strang entfernen' : 'Strang entfernen (der andere wird Teil des gemeinsamen Wegs)'" @click="removeBranch(b)"><X :size="15" /></button>
          </div>
          <ol class="steps">
            <TrailFormStep v-for="{ s, i } in indexed(b)" :key="s.key" :step="s" :index="i" :label="numbers[i]" :first="isFirst(i)" :last="isLast(i)" :err="err"
              @place="placeOnMap(s, $event)" @move="move(i, $event)" @remove="remove(i)" />
          </ol>
          <button class="btn sm" type="button" @click="addStep(b)"><Plus :size="14" /> Schritt in {{ branchLetter(b) }}</button>
        </div>
        <button v-if="form.branches.length < MAX_BRANCHES" class="btn" type="button" @click="addBranch"><Plus :size="15" /> Weiteren Strang</button>
        <button v-if="!indexed(AFTER).length" class="btn" type="button" title="Danach geht es für alle gemeinsam weiter, egal welcher Strang" @click="addStep(AFTER)"><GitMerge :size="15" /> Stränge zusammenführen</button>
      </section>

      <section v-if="form.branches.length && indexed(AFTER).length" class="merge" aria-label="Zusammenführung">
        <div class="section-title"><GitMerge :size="15" /> Danach für alle</div>
        <p class="faint info">Diese Schritte gelten wieder für alle, egal welcher Strang gewählt wurde, und zählen nach der Verzweigung weiter.</p>
        <ol class="steps">
          <TrailFormStep v-for="{ s, i } in indexed(AFTER)" :key="s.key" :step="s" :index="i" :label="numbers[i]" :first="isFirst(i)" :last="isLast(i)" :err="err"
            @place="placeOnMap(s, $event)" @move="move(i, $event)" @remove="remove(i)" />
        </ol>
        <button class="btn" type="button" @click="addStep(AFTER)"><Plus :size="15" /> Schritt hinzufügen</button>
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
.fork .section-title, .merge .section-title { display: flex; align-items: center; gap: 6px; }
.merge { margin-top: 16px; }
.fork-no { min-width: 32px; height: 32px; padding: 0 4px; box-sizing: border-box; border-radius: 16px; margin-right: 4px; display: inline-flex; align-items: center; justify-content: center; background: var(--grad); color: #160b12; font-weight: 800; font-size: 13px; letter-spacing: 0; }
.boosts { display: flex; flex-wrap: wrap; gap: 6px; }
.chip.boost { display: inline-flex; align-items: center; gap: 8px; padding: 3px 12px 3px 3px; border-radius: 999px; border: 1px solid var(--line-strong); background: none; color: var(--muted); cursor: pointer; }
.chip.boost.on { color: var(--text); border-color: var(--c); background: color-mix(in srgb, var(--c) 16%, transparent); }
.branch { border: 1px solid var(--line-strong); border-radius: 12px; padding: 10px; margin-bottom: 10px; }
.branch-head { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; }
.branch-head .input { flex: 1; }
.letter { width: 28px; height: 28px; border-radius: 7px; display: inline-flex; align-items: center; justify-content: center; background: var(--pink); color: #160b12; font-weight: 800; flex: none; }
.branch .steps { margin-bottom: 8px; }
</style>
