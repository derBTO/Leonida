import { Eye, Heart, Zap } from 'lucide-vue-next'
import type { Component } from 'vue'

/**
 * Werte-Boosts als Puzzle-Belohnung, Symbole und Farben wie im Spiel (Referenzbild von BTO):
 * Gesundheit = rosa Herz, Ausdauer = türkiser Blitz, Fokus = lila Auge; gefüllt auf dunklem Kreis.
 */
export type Boost = 'health' | 'focus' | 'stamina'
export const BOOSTS: { key: Boost; label: string; icon: Component; color: string; fill: boolean }[] = [
  { key: 'health', label: 'Gesundheit', icon: Heart, color: '#fea4cf', fill: true },
  { key: 'stamina', label: 'Ausdauer', icon: Zap, color: '#00fffb', fill: true },
  { key: 'focus', label: 'Fokus', icon: Eye, color: '#a277ff', fill: false },
]
export const boostInfo = (b: Boost) => BOOSTS.find((x) => x.key === b)!
