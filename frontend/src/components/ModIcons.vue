<script setup lang="ts">
import { computed } from 'vue'
import { modIcon, sortMods } from '../lib/mods'

/** Symbolzeile der Mods einer Waffe, immer in fester Reihenfolge (Lauf … Schaft) */
const props = withDefaults(defineProps<{ mods: readonly string[] | null | undefined; size?: number }>(), { size: 28 })
const list = computed(() => sortMods(props.mods))
</script>

<template>
  <span v-if="list.length" class="mods" :aria-label="`Mods: ${list.map((m) => m.label).join(', ')}`">
    <img v-for="m in list" :key="m.key" :src="modIcon(m.key)" :alt="m.label" :title="m.label" :width="size" :height="size" draggable="false" />
  </span>
</template>

<style scoped>
.mods { display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.mods img { display: block; }
</style>
