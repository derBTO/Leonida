import type { LootType, PinIndexItem, PoiType } from '../api/types'

/**
 * Such- und Filterregeln für Karte und Sidebar. Identisch mit der Server-Suche
 * (backend/app/Services/PinIndex.php):
 * - Groß-/Kleinschreibung egal, alle Suchwörter müssen vorkommen.
 * - Durchsucht Titel, Beschreibung, Waffen-, Fahrzeugnamen, Codes und Code-Bezeichnungen.
 * - Loottypen: mindestens einer der gewählten (ODER); 'none' = Loot-Pins ohne Loottyp.
 *   Orte mit passender Beute zählen ebenfalls (z. B. Juwelier mit Schmuck).
 * - Art: alles, Loot (inkl. Orte mit Beute), Orte oder Hinweise; POI-Kategorien (ODER) gelten nur für Orte.
 * - Unter „Alles“ sind Loottypen, Ort-Kategorien und der Chip „Hinweise“ eine gemeinsame Auswahl:
 *   ist nichts gewählt, wird alles gezeigt, sonst nur das Gewählte.
 * - author: nur Pins dieses Erstellers (null = alle).
 */
export type KindMode = 'both' | 'loot' | 'poi' | 'hint'
export type LootFilter = LootType | 'none'

export interface Bounds { west: number; south: number; east: number; north: number }

export interface FilterState {
  q: string
  mode: KindMode
  loot: LootFilter[]
  poi: PoiType[]
  showGone: boolean
  /** Chip „Hinweise“ unter „Alles“ (Teil der Auswahl wie Loottypen und Kategorien) */
  hints?: boolean
  /** Eastereggs: alle Pins (Standard) oder nur Eastereggs (Filter-Chip). Ausblenden gibt es nicht mehr. */
  eggs?: 'show' | 'only'
  author?: number | null
}

export function terms(q: string): string[] {
  return q.toLowerCase().trim().split(/\s+/u).filter(Boolean)
}

const haystacks = new WeakMap<PinIndexItem, string>()
function haystack(p: PinIndexItem): string {
  let h = haystacks.get(p)
  if (h === undefined) {
    h = [p.t, p.d, ...p.w, ...p.v, ...p.c].join('\n').toLowerCase()
    haystacks.set(p, h)
  }
  return h
}

export function matches(p: PinIndexItem, f: FilterState): boolean {
  if (f.eggs === 'only' && !p.e) return false
  if (f.author != null && p.u !== f.author) return false
  // Unter „Alles“: Sobald Loottypen, Ort-Kategorien oder „Hinweise“ gewählt sind, zählt nur die Auswahl.
  // Nur „Ammu-Nation“ gewählt → nur Ammu-Nation-Orte, keine Loot-Pins und keine Hinweise.
  const selecting = f.mode === 'both' && (f.loot.length > 0 || f.poi.length > 0 || !!f.hints)
  if (p.k === 'hint') {
    if (f.mode === 'loot' || f.mode === 'poi') return false
    if (selecting && !f.hints) return false
  } else if (f.mode === 'hint') {
    return false
  } else if (p.k === 'poi') {
    // Orte mit Beute zählen auch als Loot: unter „Loot“ und bei gewählten Loottypen
    const lootOk = f.loot.length === 0 ? p.l.length > 0 : f.loot.some((t) => t !== 'none' && p.l.includes(t))
    const catOk = f.poi.length > 0 && !!p.p && f.poi.includes(p.p)
    if (f.mode === 'loot') {
      if (!lootOk) return false
    } else if (selecting) {
      if (!(f.loot.length > 0 && lootOk) && !catOk) return false
    } else if (f.poi.length > 0 && !catOk) return false
  } else {
    if (f.mode === 'poi') return false
    if (selecting && f.loot.length === 0) return false
    if (!f.showGone && p.s === 'gone') return false
    if (f.loot.length > 0) {
      const ok = f.loot.some((t) => (t === 'none' ? p.l.length === 0 : p.l.includes(t)))
      if (!ok) return false
    }
  }
  const words = terms(f.q)
  if (words.length === 0) return true
  const h = haystack(p)
  return words.every((w) => h.includes(w))
}

/** Im Kartenausschnitt? Ortlose Hinweise können überall auftauchen und zählen immer. */
export function inBounds(p: PinIndexItem, b: Bounds): boolean {
  if (p.x === null || p.y === null) return true
  return p.x >= b.west && p.x <= b.east && p.y >= b.south && p.y <= b.north
}

const collator = new Intl.Collator('de', { sensitivity: 'base', numeric: true })
export function sortByTitle(list: PinIndexItem[]): PinIndexItem[] {
  return [...list].sort((a, b) => collator.compare(a.t, b.t) || a.id - b.id)
}
