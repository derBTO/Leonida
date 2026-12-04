<script setup lang="ts">
/** Straße (für On-Road-Handling); Lucide hat kein Straßensymbol. Strichstil wie Lucide. */
withDefaults(defineProps<{ size?: number }>(), { size: 14 })
</script>

<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
    <path d="M8 3 3 21M16 3l5 18M12 4v2.5M12 10.5v3M12 17.5V20" />
  </svg>
</template>
