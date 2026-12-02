import type { LootType } from '../api/types'

// Symbole für Kartenmarker als SVG-Strings (Fahrzeug, Schmuck: Pfade aus Lucide, ISC-Lizenz;
// Pille, Dollar, Pistole: eigene Formen), damit sie in Leaflet-DivIcons ohne Vue gerendert werden können.
const svg = (inner: string) =>
  `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">${inner}</svg>`

/** Pistolen-Silhouette (gefüllt), auch für Waffenlisten über PistolIcon.vue */
export const PISTOL_PATH =
  'M2 6h1.3v-.9h1.5v.9h15v-.9h1.1v.9H22v5h-9v2.1c0 .8-.6 1.4-1.4 1.4H9.6l-1.3 5.5H3.6l1.6-7.3L2 11Z M9.9 11h2v1.9H9.6Z'

export const LOOT: Record<LootType, { label: string; color: string; svg: string; icon: string }> = {
  vehicles: {
    label: 'Fahrzeuge',
    color: '#22d3ee',
    icon: 'Car',
    svg: svg('<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>'),
  },
  weapons: {
    label: 'Waffen',
    color: '#ff4d8d',
    icon: 'Pistol',
    svg: svg(`<path d="${PISTOL_PATH}" fill="currentColor" fill-rule="evenodd" stroke="none"/>`),
  },
  drugs: {
    label: 'Drogen',
    color: '#4ade80',
    icon: 'Pill',
    svg: svg('<g transform="rotate(-45 12 12)"><rect x="3" y="8" width="18" height="8" rx="4" stroke-width="2"/><path d="M12 8H7a4 4 0 0 0 0 8h5Z" fill="currentColor" stroke="none"/></g>'),
  },
  jewelry: {
    label: 'Schmuck',
    color: '#a78bfa',
    icon: 'Gem',
    svg: svg('<path d="M10.5 3 8 9l4 13 4-13-2.5-6"/><path d="M17 3a2 2 0 0 1 1.6.8l3 4a2 2 0 0 1 .013 2.382l-7.99 10.986a2 2 0 0 1-3.247 0l-7.99-10.986A2 2 0 0 1 2.4 7.8l2.998-3.997A2 2 0 0 1 7 3z"/><path d="M2 9h20"/>'),
  },
  cash: {
    label: 'Geld',
    color: '#fbbf24',
    icon: 'DollarSign',
    svg: svg('<path d="M12 2.5v19M16.5 6.5H10a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6H7" stroke-width="2.8"/>'),
  },
}

export const LOOT_ORDER: LootType[] = ['vehicles', 'weapons', 'drugs', 'jewelry', 'cash']
export const NO_LOOT_COLOR = '#8d89a0'
export const PIN_SVG = svg('<circle cx="12" cy="12" r="3"/>')

/** conic-gradient aus gleich großen Segmenten je Loottyp. */
export function ringGradient(types: LootType[], weights?: number[]): string {
  if (types.length === 0) return NO_LOOT_COLOR
  if (types.length === 1) return LOOT[types[0]].color
  const total = weights ? weights.reduce((a, b) => a + b, 0) : types.length
  let start = 0
  const stops = types.map((t, i) => {
    const share = ((weights ? weights[i] : 1) / total) * 360
    const seg = `${LOOT[t].color} ${start.toFixed(1)}deg ${(start + share).toFixed(1)}deg`
    start += share
    return seg
  })
  return `conic-gradient(${stops.join(', ')})`
}

export function sortLoot(types: LootType[]): LootType[] {
  return LOOT_ORDER.filter((t) => types.includes(t))
}
