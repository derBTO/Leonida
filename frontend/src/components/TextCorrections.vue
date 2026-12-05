<script setup lang="ts">
import { AlertTriangle, ArrowLeft, Check, Download, Trash2, Upload, X } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { api } from '../api/client'
import { formatDate } from '../lib/format'
import { wordDiff } from '../lib/wordDiff'
import { usePins } from '../stores/pins'
import { useUi } from '../stores/ui'

/**
 * Textkorrektur (Verwaltung): Texte exportieren, korrigierte Datei als Vorschlag hochladen,
 * Änderungen alt/neu prüfen und einzeln oder gesammelt übernehmen bzw. verwerfen.
 */
type Status = 'pending' | 'conflict' | 'applied' | 'rejected'
interface Item { key: string; label: string; old: string | null; new: string; status: Status }
interface Proposal {
  id: number
  name: string
  status: 'open' | 'done'
  created_at: string | null
  created_by: string | null
  counts: Record<Status, number>
  items?: Item[]
}

const ui = useUi()
const pins = usePins()
const list = ref<Proposal[]>([])
const current = ref<Proposal | null>(null)
const file = ref<File | null>(null)
const fileInput = ref<HTMLInputElement | null>(null)
const busy = ref(false)
const error = ref('')
const show = ref<'open' | 'all'>('open')
const selected = ref(new Set<string>())

const STATUS: Record<Status, string> = { pending: 'offen', conflict: 'Konflikt', applied: 'übernommen', rejected: 'verworfen' }

async function load() {
  list.value = (await api.get<{ items: Proposal[] }>('/api/admin/texts/proposals')).items
}
onMounted(() => load().catch(ui.error))

async function open(id: number) {
  current.value = (await api.get<{ item: Proposal }>(`/api/admin/texts/proposals/${id}`)).item
  show.value = 'open'
  selectAllPending()
}

async function uploadFile() {
  if (!file.value) return
  busy.value = true
  error.value = ''
  try {
    const data = new FormData()
    data.append('file', file.value)
    current.value = (await api.post<{ item: Proposal }>('/api/admin/texts/proposals', data)).item
    file.value = null
    if (fileInput.value) fileInput.value.value = ''
    selectAllPending()
    await load()
  } catch (e) {
    error.value = e instanceof Error ? e.message : String(e)
  } finally {
    busy.value = false
  }
}

const items = computed(() => (current.value?.items ?? []).filter((i) => show.value === 'all' || i.status === 'pending' || i.status === 'conflict'))
const pendingKeys = computed(() => (current.value?.items ?? []).filter((i) => i.status === 'pending').map((i) => i.key))
function selectAllPending() {
  selected.value = new Set(current.value?.items?.filter((i) => i.status === 'pending').map((i) => i.key) ?? [])
}
function toggle(key: string) {
  const next = new Set(selected.value)
  if (next.has(key)) next.delete(key)
  else next.add(key)
  selected.value = next
}
const allSelected = computed(() => pendingKeys.value.length > 0 && pendingKeys.value.every((k) => selected.value.has(k)))
function toggleAll() {
  selected.value = allSelected.value ? new Set() : new Set(pendingKeys.value)
}

async function decide(accept: boolean, keys = [...selected.value]) {
  if (!current.value || !keys.length) return
  busy.value = true
  try {
    const res = await api.post<{ result: { applied: number; rejected: number; conflicts: number }; item: Proposal }>(
      `/api/admin/texts/proposals/${current.value.id}/decide`, { keys, accept })
    current.value = res.item
    const r = res.result
    ui.toast(accept
      ? `${r.applied} Text${r.applied === 1 ? '' : 'e'} übernommen${r.conflicts ? `, ${r.conflicts} Konflikt${r.conflicts === 1 ? '' : 'e'}` : ''}.`
      : `${r.rejected} Änderung${r.rejected === 1 ? '' : 'en'} verworfen.`, r.conflicts ? 'error' : 'ok')
    selectAllPending()
    await load()
    // Titel in Liste und Karte auffrischen
    if (accept && r.applied) await pins.refresh().catch(() => undefined)
  } catch (e) {
    ui.error(e)
  } finally {
    busy.value = false
  }
}

async function remove(p: Proposal) {
  if (!window.confirm(`Vorschlag „${p.name}“ löschen? Bereits übernommene Texte bleiben geändert.`)) return
  try {
    await api.delete(`/api/admin/texts/proposals/${p.id}`)
    if (current.value?.id === p.id) current.value = null
    await load()
  } catch (e) {
    ui.error(e)
  }
}
</script>

<template>
  <!-- Übersicht: Export, Upload, bisherige Vorschläge -->
  <div v-if="!current">
    <h2>1. Texte exportieren</h2>
    <p class="muted">Lädt alle Texte (Titel, Beschreibungen, Hinweis-Schritte, Codes, Bildunterschriften, Puzzle, Katalog-Notizen) als JSON-Datei herunter. In der Datei nur „text“ korrigieren, „key“ und „hash“ bleiben unverändert – oder die Datei Claude geben.</p>
    <a class="btn" href="/api/admin/texts/export" download><Download :size="16" /> Texte exportieren</a>

    <h2 class="mt">2. Korrektur hochladen</h2>
    <p class="muted">Nichts wird sofort geändert: Es entsteht ein Vorschlag, den du hier Text für Text prüfst.</p>
    <div class="row">
      <input ref="fileInput" type="file" accept=".json,application/json" aria-label="Korrekturdatei" @change="file = ($event.target as HTMLInputElement).files?.[0] ?? null" />
      <button class="btn primary" type="button" :disabled="!file || busy" @click="uploadFile"><Upload :size="16" /> Als Vorschlag hochladen</button>
    </div>
    <div v-if="error" class="error-text">{{ error }}</div>

    <h2 class="mt">3. Vorschläge prüfen</h2>
    <p v-if="!list.length" class="faint">Noch keine Vorschläge.</p>
    <table v-else class="table">
      <thead><tr><th>Datei</th><th>Hochgeladen</th><th>Offen</th><th>Übernommen</th><th>Status</th><th /></tr></thead>
      <tbody>
        <tr v-for="p in list" :key="p.id">
          <td><button class="link-btn" type="button" @click="open(p.id)">{{ p.name }}</button></td>
          <td class="faint">{{ formatDate(p.created_at) }}<template v-if="p.created_by"> · {{ p.created_by }}</template></td>
          <td>{{ p.counts.pending }}<span v-if="p.counts.conflict" class="conflict-count"> + {{ p.counts.conflict }} Konflikt{{ p.counts.conflict === 1 ? '' : 'e' }}</span></td>
          <td>{{ p.counts.applied }}</td>
          <td><span class="badge" :class="p.status">{{ p.status === 'open' ? 'offen' : 'erledigt' }}</span></td>
          <td><button class="btn ghost sm icon" type="button" :aria-label="`Vorschlag ${p.name} löschen`" @click="remove(p)"><Trash2 :size="14" /></button></td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Freigabe eines Vorschlags: alt/neu je Text -->
  <div v-else class="review">
    <button class="btn ghost sm" type="button" @click="current = null; load()"><ArrowLeft :size="15" /> Alle Vorschläge</button>
    <h2>{{ current.name }}</h2>
    <p class="faint">
      {{ current.counts.pending }} offen · {{ current.counts.conflict }} Konflikt{{ current.counts.conflict === 1 ? '' : 'e' }} ·
      {{ current.counts.applied }} übernommen · {{ current.counts.rejected }} verworfen
    </p>
    <div class="toolbar">
      <label class="check"><input type="checkbox" :checked="allSelected" :disabled="!pendingKeys.length" @change="toggleAll" /> Alle offenen wählen</label>
      <button class="btn primary" type="button" :disabled="!selected.size || busy" @click="decide(true)"><Check :size="16" /> Auswahl übernehmen ({{ selected.size }})</button>
      <button class="btn" type="button" :disabled="!selected.size || busy" @click="decide(false)"><X :size="16" /> Auswahl verwerfen</button>
      <span class="spacer" />
      <label class="check"><input type="checkbox" :checked="show === 'all'" @change="show = show === 'all' ? 'open' : 'all'" /> Erledigte zeigen</label>
    </div>
    <p v-if="!items.length" class="faint">Alles erledigt. 🎉</p>
    <ul class="changes">
      <li v-for="i in items" :key="i.key" :class="i.status">
        <div class="head">
          <input v-if="i.status === 'pending'" type="checkbox" :checked="selected.has(i.key)" :aria-label="`${i.label} auswählen`" @change="toggle(i.key)" />
          <AlertTriangle v-else-if="i.status === 'conflict'" :size="16" class="warn" />
          <strong>{{ i.label }}</strong>
          <span class="badge" :class="i.status">{{ STATUS[i.status] }}</span>
          <button v-if="i.status === 'conflict'" class="btn ghost sm" type="button" :disabled="busy" @click="decide(false, [i.key])"><X :size="14" /> Verwerfen</button>
        </div>
        <p v-if="i.status === 'conflict'" class="conflict-note">Der Text wurde seit dem Export geändert und wird nicht überschrieben. Unten der aktuelle Text im Vergleich zum Vorschlag.</p>
        <div class="cols">
          <div class="col"><small>Alt</small>
            <p class="text"><template v-for="(d, n) in wordDiff(i.old ?? '', i.new)" :key="n"><del v-if="d.type === 'del'">{{ d.text }}</del><span v-else-if="d.type === 'same'">{{ d.text }}</span></template></p>
          </div>
          <div class="col"><small>Neu</small>
            <p class="text"><template v-for="(d, n) in wordDiff(i.old ?? '', i.new)" :key="n"><ins v-if="d.type === 'add'">{{ d.text }}</ins><span v-else-if="d.type === 'same'">{{ d.text }}</span></template></p>
          </div>
        </div>
      </li>
    </ul>
  </div>
</template>

<style scoped>
h2 { font-size: 20px; margin: 0 0 6px; }
.mt { margin-top: 26px; }
.row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
.link-btn { border: 0; background: none; color: var(--text); text-decoration: underline; cursor: pointer; padding: 0; font: inherit; text-align: left; }
.conflict-count { color: var(--warn); }
.badge { font-size: 12px; padding: 2px 8px; border-radius: 999px; background: rgba(255, 255, 255, 0.08); color: var(--muted); white-space: nowrap; }
.badge.open, .badge.pending { color: var(--text); }
.badge.conflict { color: var(--warn); background: rgba(251, 191, 36, 0.12); }
.badge.applied, .badge.done { color: var(--ok); background: rgba(74, 222, 128, 0.12); }
.toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 12px 0; position: sticky; top: 0; z-index: 2; padding: 8px 0; background: var(--bg-elev); }
.spacer { flex: 1; }
.check { display: flex; align-items: center; gap: 6px; cursor: pointer; }
.check input, .head input { accent-color: var(--pink); width: 16px; height: 16px; }
.changes { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 10px; }
.changes li { border: 1px solid var(--line); border-radius: 10px; padding: 10px 12px; }
.changes li.conflict { border-color: rgba(251, 191, 36, 0.45); }
.changes li.applied, .changes li.rejected { opacity: 0.6; }
.head { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 8px; }
.warn { color: var(--warn); }
.conflict-note { margin: 0 0 8px; font-size: 13px; color: var(--warn); }
.cols { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.col small { display: block; font-family: var(--font-display); letter-spacing: 0.08em; text-transform: uppercase; color: var(--faint); margin-bottom: 2px; }
.text { margin: 0; white-space: pre-wrap; overflow-wrap: anywhere; line-height: 1.5; }
del { background: rgba(255, 90, 106, 0.22); color: #ffb3bb; text-decoration: line-through; border-radius: 3px; }
ins { background: rgba(74, 222, 128, 0.2); color: #b9f6cf; text-decoration: none; border-radius: 3px; }
@media (max-width: 760px) { .cols { grid-template-columns: 1fr; } }
</style>
