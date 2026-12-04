import L from 'leaflet'
import type { PinIndexItem } from '../api/types'
import { LOOT, LOOT_ORDER, PIN_SVG, ringGradient, sortLoot } from '../lib/lootTypes'
import { EGG } from '../lib/easteregg'
import { DONE_COLOR, HINT } from '../lib/hint'
import { hasIcon, isProminent, POI, POI_STANDARD } from '../lib/poiTypes'

/**
 * Ort (POI): eigenes Icon (30 px, bringt Rahmen mit) oder abgerundetes Quadrat in der Kategoriefarbe.
 * Hat der Ort Beute (z. B. Geld und Schmuck beim Juwelier), liegt das Symbol in einem Ring in den
 * Loottyp-Farben wie bei Loot-Pins.
 */
export function poiIcon(p: PinIndexItem, selected = false): L.DivIcon {
  const type = p.p ?? 'poi'
  const types = sortLoot(p.l)
  const ring = types.length > 0
  const icon = hasIcon(type)
  const big = ring || isProminent(type)
  const size = ring ? (icon ? 24 : 22) : icon ? 30 : big ? 26 : 22
  const cls = ['poi-marker', icon ? 'icon' : isProminent(type) ? 'big' : 'light', !ring && selected ? 'selected' : ''].filter(Boolean).join(' ')
  const inner = `<div class="${cls}" style="--c:${POI[type].color};width:${size}px;height:${size}px">${POI[type].svg}</div>`
  const outer = ring ? 38 : size
  return L.divIcon({
    className: 'pin-marker-wrap',
    html: ring ? `<div class="poi-ring${selected ? ' selected' : ''}" style="--ring:${ringGradient(types)}">${inner}</div>` : inner,
    iconSize: [outer, outer],
    iconAnchor: [outer / 2, outer / 2],
  })
}

/** Hinweis: kleine Raute in Türkis mit Lupe. */
export function hintIcon(selected = false): L.DivIcon {
  return L.divIcon({
    className: 'pin-marker-wrap',
    html: `<div class="hint-marker${selected ? ' selected' : ''}" style="--c:${HINT.color}">${HINT.svg}</div>`,
    iconSize: [22, 22],
    iconAnchor: [11, 11],
  })
}

/** Easteregg: buntes Ei (Icon), ersetzt das Symbol jeder Pin-Art. */
export function eggIcon(selected = false): L.DivIcon {
  return L.divIcon({
    className: 'pin-marker-wrap',
    html: `<div class="egg-marker${selected ? ' selected' : ''}" style="--c:${EGG.color}">${EGG.svg}</div>`,
    iconSize: [25, 32],
    iconAnchor: [12.5, 16],
  })
}

export function markerIcon(p: PinIndexItem, selected = false): L.DivIcon {
  if (p.e) return eggIcon(selected)
  if (p.k === 'hint') return hintIcon(selected)
  return p.k === 'poi' ? poiIcon(p, selected) : pinIcon(p, selected)
}

/** Schrittnummer eines aktiven Puzzles über dem Pin; erledigt = grün mit Haken, verdeckt = „?“. */
export function stepBadgeIcon(label: string, state: 'open' | 'done' | 'current' | 'hidden'): L.DivIcon {
  const text = state === 'done' ? '✓' : state === 'hidden' ? '?' : label
  return L.divIcon({
    className: 'trail-badge-wrap',
    html: `<div class="trail-badge ${state}" style="--done:${DONE_COLOR}">${text}</div>`,
    iconSize: [26, 26],
    iconAnchor: [13, 34],
  })
}

/** Cluster für Orte: Quadrat mit Anzahl, Rand in der häufigsten Kategoriefarbe. */
export function poiClusterIcon(cluster: L.MarkerCluster): L.DivIcon {
  const children = cluster.getAllChildMarkers() as Array<L.Marker & { pin?: PinIndexItem }>
  const counts = new Map<string, number>()
  for (const m of children) {
    const c = m.pin?.p ? POI[m.pin.p].color : POI_STANDARD
    counts.set(c, (counts.get(c) ?? 0) + 1)
  }
  const colored = [...counts.entries()].filter(([c]) => c !== POI_STANDARD).sort((a, b) => b[1] - a[1])
  const color = colored[0]?.[0] ?? POI_STANDARD
  const n = cluster.getChildCount()
  const size = n < 10 ? 28 : n < 100 ? 32 : 38
  return L.divIcon({
    className: 'pin-cluster-wrap',
    html: `<div class="poi-cluster" style="--c:${color};width:${size}px;height:${size}px"><span>${n}</span></div>`,
    iconSize: [size, size],
  })
}

/** Marker: dunkler Kreis mit Ring in den Loottyp-Farben (mehrere Typen = Segmente). */
export function pinIcon(p: PinIndexItem, selected = false): L.DivIcon {
  const types = sortLoot(p.l)
  const glyph = types.length ? LOOT[types[0]].svg : PIN_SVG
  const color = types.length ? LOOT[types[0]].color : '#c9c5d6'
  const extra = types.length > 1 ? `<b class="more">${types.length}</b>` : ''
  const cls = ['pin-marker', `s-${p.s}`, selected ? 'selected' : ''].join(' ')
  return L.divIcon({
    className: 'pin-marker-wrap',
    html: `<div class="${cls}" style="--ring:${ringGradient(types)};--glyph:${color}"><span class="glyph">${glyph}</span>${extra}</div>`,
    iconSize: [30, 30],
    iconAnchor: [15, 15],
  })
}

/** Cluster: Anzahl und Ring mit den Farbanteilen der enthaltenen Pins. */
export function clusterIcon(cluster: L.MarkerCluster): L.DivIcon {
  const children = cluster.getAllChildMarkers() as Array<L.Marker & { pin?: PinIndexItem }>
  const counts = new Map(LOOT_ORDER.map((t) => [t, 0]))
  for (const m of children) for (const t of m.pin?.l ?? []) counts.set(t, (counts.get(t) ?? 0) + 1)
  const types = LOOT_ORDER.filter((t) => counts.get(t)! > 0)
  const ring = ringGradient(types, types.map((t) => counts.get(t)!))
  const n = cluster.getChildCount()
  const size = n < 10 ? 34 : n < 100 ? 40 : 48
  return L.divIcon({
    className: 'pin-cluster-wrap',
    html: `<div class="pin-cluster" style="--ring:${ring};width:${size}px;height:${size}px"><span>${n}</span></div>`,
    iconSize: [size, size],
  })
}
