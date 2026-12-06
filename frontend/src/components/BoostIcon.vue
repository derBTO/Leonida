<script setup lang="ts">
import { computed } from 'vue'
import { boostInfo, type Boost } from '../lib/boosts'

/** Werte-Boost-Symbol wie im Spiel: farbiges, gefülltes Symbol auf dunklem Kreis */
const props = withDefaults(defineProps<{ boost: Boost; size?: number }>(), { size: 22 })
const info = computed(() => boostInfo(props.boost))
</script>

<template>
  <span class="boost-ic" :style="{ '--c': info.color, width: `${size}px`, height: `${size}px` }" :title="info.label" aria-hidden="true">
    <component :is="info.icon" :size="Math.round(size * 0.6)" :fill="info.fill ? 'currentColor' : 'none'" :stroke-width="info.fill ? 1.5 : 2.4" />
  </span>
</template>

<style scoped>
.boost-ic { display: inline-flex; align-items: center; justify-content: center; flex: none; border-radius: 50%; background: #2b2f31; box-shadow: inset 0 0 0 1.5px #111; color: var(--c); }
</style>
