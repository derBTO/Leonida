import { defineStore } from 'pinia'
import { computed, reactive, ref, watch } from 'vue'
import type { PinIndexItem } from '../api/types'
import { inBounds, matches, sortByTitle, type Bounds, type FilterState } from '../lib/pinFilter'
import { load, save } from '../lib/storage'
import { useSession } from './session'
import { useTrails } from './trails'

export const usePins = defineStore('pins', () => {
  const session = useSession()
  const trails = useTrails()
  const items = ref<PinIndexItem[]>([])
  const loaded = ref(false)
  let etag: string | null = null

  const filter = reactive<FilterState & { viewportOnly: boolean; author: number | null }>(
    load('filter', { q: '', mode: 'both', loot: [], poi: [], showGone: true, hints: false, eggs: 'show' as 'show' | 'only', author: null as number | null, viewportOnly: false }),
  )
  // früher gab es „Eastereggs ausblenden“: gespeicherte Einstellung auf „alle“ zurücksetzen
  if ((filter.eggs as string) === 'hide') filter.eggs = 'show'
  // frühere Schalter „Hinweise zeigen“ und „Orte von gtadb.org“ gibt es nicht mehr
  const legacy = filter as Record<string, unknown>
  delete legacy.showHints
  delete legacy.showGtadb
  if (typeof filter.hints !== 'boolean') filter.hints = false
  watch(filter, () => save('filter', filter), { deep: true })

  const bounds = ref<Bounds | null>(null)

  /** Alle Pins, die Suche und Filter erfüllen – so auf der Karte angezeigt.
   *  Ist ein Puzzle aktiv, nur dessen Hinweise und Orte (unabhängig vom Filter). */
  const visible = computed(() => {
    if (trails.active) return items.value.filter((p) => trails.pinIds.has(p.id))
    // Ersteller-Filter nur für Angemeldete (nur sie sehen die Benutzerliste)
    const f = session.user ? filter : { ...filter, author: null }
    const pinned = trails.pinIds
    return items.value.filter((p) => pinned.has(p.id) || matches(p, f))
  })
  /** Liste in der Sidebar: zusätzlich optional nur im Kartenausschnitt, alphabetisch. */
  const listed = computed(() => {
    const list = filter.viewportOnly && bounds.value ? visible.value.filter((p) => inBounds(p, bounds.value!)) : visible.value
    return sortByTitle(list)
  })
  const byId = computed(() => new Map(items.value.map((p) => [p.id, p])))

  async function fetchAll() {
    const res = await fetch('/api/pins', { headers: { Accept: 'application/json', ...(etag ? { 'If-None-Match': etag } : {}) }, credentials: 'same-origin' })
    if (res.status === 304) return
    if (!res.ok) throw new Error('Pins konnten nicht geladen werden.')
    etag = res.headers.get('ETag')
    items.value = (await res.json()).pins
    loaded.value = true
  }

  /** Irgendein Filter (außer „Nur im Kartenausschnitt“) schränkt die Anzeige ein */
  const filtersActive = computed(() => filter.q !== '' || filter.loot.length > 0 || filter.poi.length > 0 || filter.mode !== 'both' || !filter.showGone || !!filter.hints || filter.author != null || (filter.eggs ?? 'show') !== 'show')

  /** Nach dem Anlegen eines Pins: Filter und Puzzle-Ansicht lösen, damit der neue Pin sicher zu sehen ist.
   *  Gibt zurück, ob etwas zurückgesetzt wurde. */
  function revealNew(): boolean {
    const any = filtersActive.value || !!trails.active
    if (filtersActive.value) resetFilter()
    if (trails.active) trails.clear()
    return any
  }

  function resetFilter() {
    filter.q = ''
    filter.mode = 'both'
    filter.poi = []
    filter.loot = []
    filter.showGone = true
    filter.hints = false
    filter.author = null
    filter.eggs = 'show'
  }

  async function refresh() {
    await fetchAll()
  }

  return { items, loaded, filter, bounds, visible, listed, byId, fetchAll, refresh, resetFilter, filtersActive, revealNew }
})
