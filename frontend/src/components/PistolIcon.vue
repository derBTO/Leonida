<script setup lang="ts">
import { PISTOL_PATH } from '../lib/lootTypes'

withDefaults(defineProps<{ size?: number }>(), { size: 14 })
</script>

<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" aria-hidden="true" class="pistol-icon">
    <path :d="PISTOL_PATH" fill="currentColor" fill-rule="evenodd" />
  </svg>
</template>
