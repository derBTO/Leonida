<script setup lang="ts">
import { ArrowLeft, Car, EyeOff, GitFork, GitMerge, Map as MapIcon, Pencil, RotateCcw, Trash2, Trophy } from 'lucide-vue-next'
import PistolIcon from '../components/PistolIcon.vue'
import { computed, ref, watch } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { api } from '../api/client'
import type { Trail, TrailStep } from '../api/types'
import LegendaryStar from '../components/LegendaryStar.vue'
import RichText from '../components/RichText.vue'
import TrailStepItem from '../components/TrailStepItem.vue'
import TrailForm from '../components/TrailForm.vue'
import { formatDate } from '../lib/format'
import { boostInfo } from '../lib/boosts'
import BoostIcon from '../components/BoostIcon.vue'
import { branchLetter, forkNumber, mergeIndex, stepLabels } from '../lib/trailSteps'
import { useSession } from '../stores/session'
import { useTrails } from '../stores/trails'
import { useUi } from '../stores/ui'

/** Ein Puzzle mit allen Schritten, eigenem Fortschritt und Spoiler-Schutz. */
const props = defineProps<{ id: string }>()
const session = useSession()
const trails = useTrails()
const ui = useUi()
const router = useRouter()
const trail = ref<Trail | null>(null)
const error = ref<string | null>(null)
const editing = ref(false)
const draft = trails.draft?.resume && trails.draft.trailId === Number(props.id) ? trails.draft : null
if (draft) editing.value = true

async function load() {
  error.value = null
  try {
    trail.value = (await api.get<{ item: Trail }>(`/api/trails/${props.id}`)).item
  } catch (e) {
    error.value = e instanceof Error ? e.message : String(e)
  }
}
watch(() => [props.id, session.user?.id], load, { immediate: true })

const labels = computed(() => stepLabels(trail.value?.steps ?? []))
const label = (s: TrailStep) => labels.value[trail.value?.steps.indexOf(s) ?? -1] ?? ''
/** gemeinsame Schritte vor der Verzweigung und nach der Zusammenführung */
const merge = computed(() => mergeIndex(trail.value?.steps ?? []))
const common = computed(() => trail.value?.steps.filter((s, i) => s.branch == null && (merge.value < 0 || i < merge.value)) ?? [])
/** Verzweigung gilt als erledigt, sobald ein Strang komplett abgehakt ist */
const forkDone = computed(() => !!trail.value?.branches.some((_, b) => {
  const steps = trail.value!.steps.filter((s) => s.branch === b)
  return steps.length > 0 && steps.every((s) => s.done)
}))
const after = computed(() => (merge.value < 0 ? [] : trail.value?.steps.slice(merge.value) ?? []))
/** parallel = gleiche Nummer wie der vorige Schritt desselben Strangs */
const isParallel = (s: TrailStep) => {
  const same = trail.value?.steps.filter((x) => x.branch === s.branch) ?? []
  const i = same.indexOf(s)
  return i > 0 && same[i - 1].position === s.position
}
const hidden = (s: TrailStep) => (trail.value ? trails.isHidden(trail.value, s.id) : false)
const done = computed(() => trail.value?.steps_done ?? 0)

async function toggle(s: TrailStep) {
  if (!trail.value) return
  try {
    const next = await trails.setDone(trail.value.id, s.id, !s.done)
    if (next) trail.value = next
  } catch (e) {
    ui.error(e)
  }
}
async function reset() {
  if (!trail.value || !window.confirm('Eigenen Fortschritt dieses Puzzles zurücksetzen?')) return
  try {
    trail.value = (await api.delete<{ item: Trail }>(`/api/trails/${trail.value.id}/progress`)).item
    if (trails.activeId === trail.value.id) await trails.reload()
    else trails.version++
  } catch (e) {
    ui.error(e)
  }
}
function showOnMap(step?: TrailStep) {
  if (!trail.value) return
  router.push({ path: step?.pin ? `/pin/${step.pin.id}` : '/', query: { spur: String(trail.value.id), ...(step ? { schritt: String(step.id) } : {}) } })
}
async function remove() {
  if (!trail.value || !window.confirm(`Puzzle „${trail.value.name}“ löschen? Die Pins bleiben erhalten.`)) return
  try {
    await api.delete(`/api/trails/${trail.value.id}`)
    if (trails.activeId === trail.value.id) trails.clear()
    trails.version++
    ui.toast('Puzzle gelöscht.', 'ok')
    router.push('/puzzle')
  } catch (e) {
    ui.error(e)
  }
}
async function saved(t: Trail) {
  editing.value = false
  trail.value = t
  if (trails.activeId === t.id) await trails.reload()
  else trails.version++
}
</script>

<template>
  <div class="page">
    <div class="wrap">
      <RouterLink to="/puzzle" class="back muted"><ArrowLeft :size="16" /> Alle Puzzle</RouterLink>
      <div v-if="error" class="error-text">{{ error }}</div>
      <div v-else-if="!trail" class="muted">Lade …</div>
      <template v-else>
        <div class="panel box">
          <div class="title-row">
            <h1>{{ trail.name }}</h1>
            <button class="btn primary" type="button" :disabled="!trail.steps.some((s) => s.pin)" @click="showOnMap()"><MapIcon :size="16" /> Auf Karte zeigen</button>
          </div>
          <p v-if="trail.description" class="desc"><RichText :text="trail.description" /></p>
          <div v-if="trail.vehicles.length || trail.weapons.length || trail.boosts?.length" class="rewards">
            <span class="label"><Trophy :size="15" /> Belohnung</span>
            <RouterLink v-for="v in trail.vehicles" :key="`v${v.id}`" :to="`/fahrzeuge/${v.id}`" class="reward"><Car :size="14" />{{ v.name }}</RouterLink>
            <RouterLink v-for="w in trail.weapons" :key="`w${w.id}`" :to="`/waffen/${w.id}`" class="reward" :class="{ 'legendary-name': w.is_legendary }">
              <PistolIcon :size="14" />{{ w.name }}<LegendaryStar v-if="w.is_legendary" :size="13" />
            </RouterLink>
            <span v-for="b in trail.boosts ?? []" :key="b" class="reward boost" :style="{ '--c': boostInfo(b).color }" :title="`Werte-Boost: ${boostInfo(b).label}`">
              <BoostIcon :boost="b" :size="22" />{{ boostInfo(b).label }}</span>
          </div>
          <div class="toolbar">
            <span v-if="session.loggedIn" class="progress"><strong>{{ done }}</strong> von {{ trail.steps_total }} erledigt<template v-if="trail.branches.length"> (ein Weg)</template></span>
            <span v-else class="faint">Anmelden, um den eigenen Fortschritt abzuhaken.</span>
            <label class="toggle" title="Spätere Schritte erst nach dem Abhaken zeigen">
              <input type="checkbox" :checked="trails.spoiler" @change="trails.setSpoiler(($event.target as HTMLInputElement).checked)" />
              <EyeOff :size="15" /> Spoiler-Schutz
            </label>
            <button v-if="session.loggedIn && done" class="btn ghost sm" type="button" @click="reset"><RotateCcw :size="14" /> Fortschritt zurücksetzen</button>
          </div>

          <ol class="steps">
            <TrailStepItem v-for="s in common" :key="s.id" :step="s" :label="label(s)" :hidden="hidden(s)" :parallel="isParallel(s)"
              @toggle="toggle(s)" @reveal="trails.reveal(s.id)" @show="showOnMap(s)" />
          </ol>
          <section v-if="trail.branches.length" class="fork" aria-label="Verzweigung">
            <div class="fork-head"><span class="fork-no" :class="{ done: forkDone }" :title="forkDone ? 'Ein Strang ist erledigt' : undefined">{{ forkNumber(trail.steps) }}</span><GitFork :size="16" /> Verzweigung <span class="faint">– je nach Entscheidung geht es in einem Strang weiter</span></div>
            <div class="branches" :style="{ '--n': trail.branches.length }">
              <div v-for="(name, b) in trail.branches" :key="b" class="branch">
                <div class="branch-head"><span class="letter">{{ branchLetter(b) }}</span> {{ name }}</div>
                <ol class="steps">
                  <TrailStepItem v-for="s in trail.steps.filter((x) => x.branch === b)" :key="s.id" :step="s" :label="label(s)" :hidden="hidden(s)" :parallel="isParallel(s)"
                    @toggle="toggle(s)" @reveal="trails.reveal(s.id)" @show="showOnMap(s)" />
                </ol>
              </div>
            </div>
          </section>
          <section v-if="after.length" class="merge" aria-label="Zusammenführung">
            <div class="fork-head"><GitMerge :size="16" /> Danach für alle <span class="faint">– egal welcher Strang</span></div>
            <ol class="steps">
              <TrailStepItem v-for="s in after" :key="s.id" :step="s" :label="label(s)" :hidden="hidden(s)" :parallel="isParallel(s)"
                @toggle="toggle(s)" @reveal="trails.reveal(s.id)" @show="showOnMap(s)" />
            </ol>
          </section>
          <p v-if="!trail.steps.length" class="empty">Noch keine Schritte.</p>

          <div v-if="session.canModify(trail.created_by_id)" class="actions">
            <button class="btn" type="button" @click="editing = true"><Pencil :size="15" /> Bearbeiten</button>
            <button class="btn danger" type="button" @click="remove"><Trash2 :size="15" /> Löschen</button>
          </div>
          <div class="meta faint">
            Erstellt {{ formatDate(trail.created_at) }}<template v-if="trail.created_by"> von {{ trail.created_by }}</template> ·
            bearbeitet {{ formatDate(trail.updated_at) }}<template v-if="trail.updated_by"> von {{ trail.updated_by }}</template>
          </div>
        </div>
      </template>
    </div>
    <TrailForm v-if="editing && trail" :trail="trail" :draft="draft" @close="editing = false" @saved="saved" />
  </div>
</template>

<style scoped>
@import './page.css';
.wrap { max-width: 820px !important; }
.back { display: inline-flex; align-items: center; gap: 6px; text-decoration: none; margin-bottom: 14px; }
.box { padding: 20px; }
.title-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.title-row h1 { margin: 0; }
.desc { white-space: pre-wrap; margin: 10px 0; }
.rewards { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 10px 0; }
.rewards .label { display: inline-flex; align-items: center; gap: 5px; color: #facc15; font-family: var(--font-display); font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; font-size: 13px; margin-right: 4px; }
.reward { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border: 1px solid var(--line-strong); border-radius: 999px; text-decoration: none; font-size: 13.5px; }
.reward:hover { background: var(--panel-hover); }
.reward.boost { padding-left: 3px; }
.reward.boost:hover { background: none; }
/* gleiche Größe wie die Schrittnummern (TrailStepItem .num) */
.fork-no { min-width: 34px; height: 34px; padding: 0 4px; box-sizing: border-box; flex: none; border-radius: 17px; border: 2px solid #fff; display: inline-flex; align-items: center; justify-content: center; background: var(--grad); color: #160b12; font-family: var(--font); font-weight: 800; font-size: 15px; letter-spacing: 0; margin-right: 6px; }
.fork-no.done { background: #4ade80; }
.toolbar { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin: 14px 0 6px; font-size: 14px; }
.progress strong { color: #4ade80; }
.toggle { display: flex; align-items: center; gap: 6px; color: var(--muted); cursor: pointer; }
.toggle input { accent-color: var(--pink); }
.steps { list-style: none; padding: 0; margin: 12px 0; display: flex; flex-direction: column; }
.fork { margin: 6px 0 12px; }
.merge { margin: 0 0 12px; }
.fork-head { display: flex; align-items: center; gap: 8px; font-family: var(--font-display); font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; font-size: 14px; color: var(--pink); }
.fork-head .faint { font-family: var(--font); text-transform: none; letter-spacing: 0; font-weight: 400; font-size: 13px; }
.branches { display: grid; grid-template-columns: repeat(var(--n), minmax(0, 1fr)); gap: 12px; margin-top: 8px; }
.branch { border: 1px solid var(--line); border-radius: 10px; padding: 10px 12px 2px; background: rgba(255, 255, 255, 0.02); min-width: 0; }
.branch-head { display: flex; align-items: center; gap: 8px; font-weight: 700; }
.letter { width: 24px; height: 24px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; background: var(--pink); color: #160b12; font-weight: 800; font-size: 13px; flex: none; }
.branch .steps { margin: 4px 0; }
@media (max-width: 700px) { .branches { grid-template-columns: 1fr; } }
.actions { display: flex; gap: 8px; margin-top: 12px; }
.meta { font-size: 12px; margin-top: 10px; }
</style>
