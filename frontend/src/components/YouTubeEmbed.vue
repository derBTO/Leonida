<script setup lang="ts">
import { ExternalLink, Youtube } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import type { YouTubeRef } from '../api/types'

/**
 * YouTube-Video in einem Hinweis-Schritt. Bis zum Klick wird nichts von YouTube geladen
 * (kein Vorschaubild, keine Verbindung zu Google); danach über youtube-nocookie.com.
 */
const props = defineProps<{ video: YouTubeRef; label?: string }>()
const active = ref(false)
const src = computed(() => {
  const params = new URLSearchParams({ autoplay: '1', rel: '0', modestbranding: '1', playsinline: '1' })
  if (props.video.start) params.set('start', String(props.video.start))
  return `https://www.youtube-nocookie.com/embed/${encodeURIComponent(props.video.id)}?${params}`
})
</script>

<template>
  <div class="yt">
    <iframe
      v-if="active"
      :src="src"
      :title="label ?? 'YouTube-Video'"
      allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
      allowfullscreen
      referrerpolicy="strict-origin-when-cross-origin"
    />
    <button v-else type="button" class="consent" @click="active = true">
      <Youtube :size="42" class="logo" />
      <strong>Video von YouTube laden</strong>
      <span>Beim Abspielen werden Daten an YouTube (Google) übertragen.</span>
    </button>
    <a class="open" :href="video.url" target="_blank" rel="noopener noreferrer"><ExternalLink :size="13" /> Auf YouTube öffnen</a>
  </div>
</template>

<style scoped>
.yt { margin: 0 0 8px; }
iframe, .consent { display: block; width: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: 8px; background: #000; }
.consent { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; padding: 16px; color: #fff; cursor: pointer; background: linear-gradient(135deg, #1b1826, #0d0c12); border: 1px solid var(--line); text-align: center; font: inherit; }
.consent:hover .logo, .consent:focus-visible .logo { color: #ef4444; }
.consent span { font-size: 12px; color: var(--muted); max-width: 32ch; }
.logo { color: #f87171; transition: color 0.15s; }
.open { display: inline-flex; align-items: center; gap: 4px; margin-top: 4px; font-size: 12px; color: var(--muted); }
</style>
