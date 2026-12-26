<script setup lang="ts">
import { ArrowDown, ArrowUp, ImagePlus, Plus, Trash2, X, Youtube } from 'lucide-vue-next'
import { ref } from 'vue'
import { api, upload as uploadWithProgress } from '../api/client'
import type { HintStepRow as StepRow, MediaRef } from '../api/types'
import { dropProblem } from '../lib/drop'
import { formatDuration, isVideoFile, prepareVideo } from '../lib/video'
import { parseYouTube } from '../lib/youtube'
import { useSession } from '../stores/session'
import { useUi } from '../stores/ui'

/**
 * Schritte eines Hinweises bearbeiten: jeder Schritt hat einen Text und optional ein Bild oder
 * ein kurzes Video (oben, Text darunter). Dateien werden sofort hochgeladen und beim Speichern
 * zugeordnet. Bei Videos prüft der Browser vorher das Format und erzeugt das Vorschaubild.
 * Für größere Videos gibt es statt einer Datei einen YouTube-Link (nicht gelistet reicht).
 */

const steps = defineModel<StepRow[]>({ required: true })
defineProps<{ errors?: Record<string, string[]> }>()
const ui = useUi()
const session = useSession()
const uploading = ref<number | null>(null)
/** Upload-Fortschritt in % (nur Videos) und Phase für die Anzeige */
const progress = ref<number | null>(null)
const phase = ref('')
/** Schritte, bei denen das YouTube-Feld offen ist */
const youtubeOpen = ref(new Set<number>())
let seq = Math.max(0, ...steps.value.map((s) => s.key))

function add() {
  steps.value = [...steps.value, { key: ++seq, text: '', image: null, youtube: '' }]
}
function remove(i: number) {
  steps.value = steps.value.filter((_, j) => j !== i)
}
function move(i: number, d: number) {
  const j = i + d
  if (j < 0 || j >= steps.value.length) return
  const s = [...steps.value]
  ;[s[i], s[j]] = [s[j], s[i]]
  steps.value = s
}
function onDrop(step: StepRow, e: DragEvent) {
  const problem = dropProblem(e.dataTransfer)
  if (problem) return ui.toast(problem, 'error', 9000)
  upload(step, e.dataTransfer?.files)
}

async function upload(step: StepRow, files: FileList | File[] | null | undefined) {
  // beim Ziehen liefern manche Programme mehrere Dateien (z. B. Video plus Vorschaubild) → Video zuerst
  const list = [...(files ?? [])]
  const file = list.find(isVideoFile) ?? list.find((f) => f.type.startsWith('image/')) ?? list[0]
  if (!file) return
  const data = new FormData()
  data.append('file', file)
  uploading.value = step.key
  try {
    if (isVideoFile(file)) {
      const limits = session.meta?.limits
      phase.value = 'Prüfe Video …'
      const video = await prepareVideo(file, limits?.video_max_mb ?? 20, limits?.video_max_seconds ?? 120)
      data.append('poster', video.poster, 'poster.jpg')
      data.append('duration', String(Math.round(video.duration * 10) / 10))
      phase.value = 'Lade Video hoch …'
      progress.value = 0
      step.image = (await uploadWithProgress<{ media: MediaRef }>('/api/media/video', data, (p) => (progress.value = p))).media
      step.youtube = ''
      return
    }
    phase.value = 'Lade hoch …'
    step.image = (await api.post<{ media: MediaRef }>('/api/media', data)).media
    step.youtube = ''
  } catch (e) {
    ui.error(e)
  } finally {
    uploading.value = null
    progress.value = null
  }
}
function closeYouTube(step: StepRow) {
  step.youtube = ''
  const open = new Set(youtubeOpen.value)
  open.delete(step.key)
  youtubeOpen.value = open
}
function toggleYouTube(step: StepRow) {
  const open = new Set(youtubeOpen.value)
  if (open.has(step.key)) open.delete(step.key)
  else open.add(step.key)
  youtubeOpen.value = open
}
function paste(step: StepRow, e: ClipboardEvent) {
  const files = [...(e.clipboardData?.files ?? [])].filter((f) => f.type.startsWith('image/') || isVideoFile(f))
  if (files.length) {
    e.preventDefault()
    upload(step, files)
  }
}
</script>

<template>
  <ol class="steps">
    <li v-for="(s, i) in steps" :key="s.key" class="step">
      <div class="num">{{ i + 1 }}</div>
      <div class="body">
        <div v-if="s.image?.kind === 'video'" class="img video">
          <video :src="s.image.url" :poster="s.image.poster_url" controls playsinline preload="metadata" :aria-label="`Video zu Schritt ${i + 1}`" />
          <span class="dur">{{ formatDuration(s.image.duration) }}</span>
          <button class="btn ghost sm icon" type="button" aria-label="Video entfernen" title="Video entfernen" @click="s.image = null"><X :size="15" /></button>
        </div>
        <div v-else-if="s.image" class="img">
          <img :src="s.image.thumb_url" :alt="`Bild zu Schritt ${i + 1}`" />
          <button class="btn ghost sm icon" type="button" aria-label="Bild entfernen" title="Bild entfernen" @click="s.image = null"><X :size="15" /></button>
        </div>
        <template v-else>
          <div v-if="!s.youtube && !youtubeOpen.has(s.key)" class="add-row">
            <label class="add-img" :class="{ busy: uploading === s.key }" @dragover.prevent @drop.prevent="onDrop(s, $event)">
              <ImagePlus :size="16" />
              <span v-if="uploading === s.key">{{ phase }}<template v-if="progress !== null"> {{ progress }} %</template></span>
              <span v-else>Bild oder Video hinzufügen (optional, auch per Ziehen oder Einfügen)</span>
              <input type="file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" :aria-label="`Schritt ${i + 1}: Bild oder Video`" hidden @change="upload(s, ($event.target as HTMLInputElement).files); ($event.target as HTMLInputElement).value = ''" />
            </label>
            <button class="btn ghost sm" type="button" title="Größeres Video über YouTube einbinden" :disabled="uploading === s.key" @click="toggleYouTube(s)"><Youtube :size="15" /> YouTube</button>
          </div>
          <div v-else class="yt-row">
            <Youtube :size="16" class="yt-icon" />
            <input v-model="s.youtube" class="input" type="url" inputmode="url" placeholder="YouTube-Link, z. B. https://youtu.be/… (nicht gelistet reicht)" :aria-label="`Schritt ${i + 1}: YouTube-Link`" />
            <button class="btn ghost sm icon" type="button" aria-label="YouTube-Link entfernen" title="YouTube-Link entfernen" @click="closeYouTube(s)"><X :size="15" /></button>
          </div>
          <div v-if="s.youtube && !parseYouTube(s.youtube)" class="hint-text">Das sieht nicht nach einem YouTube-Link aus.</div>
          <div v-else-if="s.youtube" class="hint-text">Wird erst nach Klick geladen (ohne Cookies, über youtube-nocookie.com).</div>
          <div v-if="errors?.[`steps.${i}.youtube`]" class="error-text">{{ errors[`steps.${i}.youtube`][0] }}</div>
        </template>
        <textarea class="input" v-model="s.text" maxlength="10000" :placeholder="s.image ? (s.image.kind === 'video' ? 'Text zum Video' : 'Text zum Bild') : 'z. B. Als Erstes müssen wir auf die Insel schwimmen.'" :aria-label="`Schritt ${i + 1}: Text`" @paste="paste(s, $event)" />
        <div v-if="errors?.[`steps.${i}.text`]" class="error-text">{{ errors[`steps.${i}.text`][0] }}</div>
      </div>
      <div class="tools">
        <button class="btn ghost sm icon" type="button" aria-label="Nach oben" :disabled="i === 0" @click="move(i, -1)"><ArrowUp :size="15" /></button>
        <button class="btn ghost sm icon" type="button" aria-label="Nach unten" :disabled="i === steps.length - 1" @click="move(i, 1)"><ArrowDown :size="15" /></button>
        <button class="btn ghost sm icon" type="button" aria-label="Schritt entfernen" @click="remove(i)"><Trash2 :size="15" /></button>
      </div>
    </li>
  </ol>
  <button class="btn" type="button" @click="add"><Plus :size="15" /> Schritt hinzufügen</button>
</template>

<style scoped>
.steps { list-style: none; margin: 0 0 10px; padding: 0; display: flex; flex-direction: column; gap: 10px; }
.step { display: grid; grid-template-columns: 32px 1fr auto; gap: 10px; padding: 10px; border: 1px solid var(--line); border-radius: 10px; background: rgba(255, 255, 255, 0.02); }
.num { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #0d2a28; border: 1.5px solid #2dd4bf; color: #2dd4bf; font-weight: 800; font-size: 13px; }
.body { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.body textarea { min-height: 60px; }
.img { position: relative; align-self: flex-start; }
.img img { display: block; max-width: 100%; max-height: 180px; border-radius: 8px; }
.img.video { align-self: stretch; max-width: 420px; }
.img video { display: block; width: 100%; max-height: 240px; border-radius: 8px; background: #000; }
.dur { position: absolute; left: 6px; top: 6px; padding: 1px 7px; border-radius: 999px; background: rgba(0, 0, 0, 0.7); color: #fff; font-size: 12px; font-weight: 700; }
.img .btn { position: absolute; top: 4px; right: 4px; background: rgba(0, 0, 0, 0.6); }
.add-row { display: flex; gap: 6px; align-items: stretch; }
.add-row .add-img { flex: 1; }
.yt-row { display: flex; gap: 6px; align-items: center; }
.yt-row .input { flex: 1; }
.yt-icon { color: #f87171; flex: none; }
.hint-text { font-size: 12px; color: var(--muted); }
.add-img { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border: 1px dashed var(--line-strong); border-radius: var(--radius-sm); color: var(--muted); font-size: 13px; cursor: pointer; }
.add-img:hover { border-color: #2dd4bf; color: var(--text); }
.add-img.busy { opacity: 0.6; pointer-events: none; }
.tools { display: flex; flex-direction: column; gap: 2px; }
</style>
