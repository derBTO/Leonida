<script setup lang="ts">
import { Backpack, MapPin, Mountain, Plus, Search, User } from 'lucide-vue-next'
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import type { LookupCategory, Vehicle, VehicleSummary, Weapon, WeaponSummary } from '../api/types'
import AuthorSelect from '../components/AuthorSelect.vue'
import LegendaryStar from '../components/LegendaryStar.vue'
import MediaImage from '../components/MediaImage.vue'
import ModIcons from '../components/ModIcons.vue'
import RoadIcon from '../components/RoadIcon.vue'
import VehicleForm from '../components/VehicleForm.vue'
import WeaponForm from '../components/WeaponForm.vue'
import { formatStat } from '../lib/format'
import { useCatalog } from '../stores/catalog'
import { useSession } from '../stores/session'
import { useUi } from '../stores/ui'

/** Durchsuchbare Übersicht aller Waffen bzw. Fahrzeuge. */
const props = defineProps<{ kind: 'weapons' | 'vehicles' }>()
const catalog = useCatalog()
const session = useSession()
const ui = useUi()
const router = useRouter()
const q = ref('')
const group = ref<number | ''>('')
const onlyLegendary = ref(false)
const author = ref<number | null>(null)
/**
 * Fundort-Filter, Standard an: angemeldet nur, was man selbst gefunden hat (eigene Fundorte),
 * Gäste alles mit mindestens einem Fundort.
 */
type FoundFilter = 'all' | 'found' | 'mine'
const defaultFound = (): FoundFilter => (session.loggedIn ? 'mine' : 'found')
const found = ref<FoundFilter>(defaultFound())
watch(() => session.loggedIn, () => { if (found.value !== 'all') found.value = defaultFound() })
const creating = ref(false)
const isWeapons = computed(() => props.kind === 'weapons')
const groupCategory = computed<LookupCategory>(() => (isWeapons.value ? 'weapon_type' : 'vehicle_class'))
const base = computed(() => (isWeapons.value ? '/waffen' : '/fahrzeuge'))

async function load() {
  try {
    await (isWeapons.value ? catalog.loadWeapons(true) : catalog.loadVehicles(true))
    await catalog.loadLookups(groupCategory.value)
  } catch (e) {
    ui.error(e)
  }
}
onMounted(load)
watch(() => props.kind, () => { q.value = ''; group.value = ''; onlyLegendary.value = false; load() })

const items = computed<(WeaponSummary | VehicleSummary)[]>(() => {
  const all = ((isWeapons.value ? catalog.weapons : catalog.vehicles) ?? []) as (WeaponSummary | VehicleSummary)[]
  const words = q.value.toLowerCase().split(/\s+/).filter(Boolean)
  return all.filter((i) => {
    const groupId = 'weapon_type' in i ? i.weapon_type?.id : (i as VehicleSummary).vehicle_class?.id
    if (group.value !== '' && groupId !== group.value) return false
    if (onlyLegendary.value && !('weapon_type' in i && i.is_legendary)) return false
    if (found.value === 'found' && !(i.location_count ?? 0)) return false
    if (found.value === 'mine' && !(session.user && i.finder_ids?.includes(session.user.id))) return false
    // angelegt oder bearbeitet (editor_ids), sonst nur angelegt
    if (author.value !== null && session.user && !(i.editor_ids ?? [i.created_by_id]).includes(author.value)) return false
    const text = [i.name, 'weapon_type' in i ? i.weapon_type?.name : (i as VehicleSummary).manufacturer?.name, 'vehicle_class' in i ? i.vehicle_class?.name : ''].join(' ').toLowerCase()
    return words.every((w) => text.includes(w))
  })
})
const sub = (i: WeaponSummary | VehicleSummary) =>
  'weapon_type' in i ? i.weapon_type?.name ?? 'Typ unbekannt' : [(i as VehicleSummary).manufacturer?.name, (i as VehicleSummary).vehicle_class?.name].filter(Boolean).join(' · ') || 'Hersteller unbekannt'
/** Kurzwerte der Kachel als Balken; On-/Offroad-Rating steht als Zahl in der Fußzeile */
const mainStats = (i: WeaponSummary | VehicleSummary): { label: string; title?: string; v: number | null; b?: number | null }[] =>
  'weapon_type' in i
    ? [
        { label: 'Schaden', v: i.stats.damage, b: i.base_stats?.damage },
        { label: 'Genauigkeit', v: i.stats.accuracy, b: i.base_stats?.accuracy },
        { label: 'Reichweite', v: i.stats.range, b: i.base_stats?.range },
      ]
    : [
        { label: 'Tempo', v: (i as VehicleSummary).stats.speed },
        { label: 'Beschl.', v: (i as VehicleSummary).stats.acceleration },
        { label: 'Belastb.', v: (i as VehicleSummary).stats.durability },
      ]

function created(item: Weapon | Vehicle) {
  creating.value = false
  router.push(`${base.value}/${item.id}`)
}
</script>

<template>
  <div class="page">
    <div class="head">
      <h1>{{ isWeapons ? 'Waffen' : 'Fahrzeuge' }}</h1>
      <div class="tools">
        <div class="search"><Search :size="16" class="icon" /><input class="input" type="search" placeholder="Suchen …" v-model="q" /></div>
        <select class="input sel" v-model="group" :aria-label="isWeapons ? 'Waffentyp' : 'Fahrzeugklasse'">
          <option value="">{{ isWeapons ? 'Alle Waffentypen' : 'Alle Klassen' }}</option>
          <option v-for="v in catalog.lookups[groupCategory] ?? []" :key="v.id" :value="v.id">{{ v.name }}</option>
        </select>
        <select class="input sel" v-model="found" aria-label="Fundort-Filter">
          <option value="all">Alle {{ isWeapons ? 'Waffen' : 'Fahrzeuge' }}</option>
          <option value="found">Mit Fundort</option>
          <option v-if="session.loggedIn" value="mine">Von mir gefunden</option>
        </select>
        <AuthorSelect v-model="author" />
        <label v-if="isWeapons" class="legend-toggle"><input type="checkbox" v-model="onlyLegendary" /> Nur legendäre <LegendaryStar :size="14" /></label>
        <button v-if="session.canEditCatalog" class="btn primary" type="button" @click="creating = true"><Plus :size="16" /> {{ isWeapons ? 'Neue Waffe' : 'Neues Fahrzeug' }}</button>
      </div>
    </div>
    <div class="muted count">{{ items.length }} Einträge<template v-if="found !== 'all'"> · {{ found === 'mine' ? 'nur von dir gefundene' : 'nur mit Fundort' }} – <button class="link-btn" type="button" @click="found = 'all'">alle zeigen</button></template></div>
    <div class="grid">
      <RouterLink v-for="i in items" :key="i.id" :to="`${base}/${i.id}`" class="tile panel">
        <div class="img"><MediaImage :media="i.image" thumb :alt="i.name" /></div>
        <div class="info">
          <h3 :class="{ 'legendary-name': 'is_legendary' in i && i.is_legendary }">{{ i.name }}<LegendaryStar v-if="'is_legendary' in i && i.is_legendary" :size="16" /></h3>
          <div class="sub">{{ sub(i) }}</div>
          <div class="mini">
            <div v-for="s in mainStats(i)" :key="s.label" :title="s.title"><span>{{ s.label }}</span><b>{{ formatStat(s.v) }}</b><i><em :style="{ width: `${(s.v ?? 0) * 10}%` }" /><u v-if="s.b !== null && s.b !== undefined" :style="{ left: `${s.b * 10}%` }" /></i></div>
          </div>
          <div class="loc faint">
            <template v-if="!('weapon_type' in i)">
              <span title="Sitzplätze"><User :size="13" /> {{ (i as VehicleSummary).seats ?? '–' }}</span>
              <span title="Lagerplätze"><Backpack :size="13" /> {{ (i as VehicleSummary).storage_slots ?? '–' }}</span>
              <span title="On Road Rating"><RoadIcon :size="13" /> {{ (i as VehicleSummary).rating_on_road ?? '–' }}</span>
              <span title="Off Road Rating"><Mountain :size="13" /> {{ (i as VehicleSummary).rating_off_road ?? '–' }}</span>
            </template>
            <ModIcons v-if="'weapon_type' in i" :mods="(i as WeaponSummary).mods" :size="22" />
            <span><MapPin :size="13" /> {{ i.location_count ?? 0 }} Fundorte</span>
          </div>
        </div>
      </RouterLink>
    </div>
    <div v-if="(isWeapons ? catalog.weapons : catalog.vehicles) && !items.length" class="empty">Nichts gefunden.</div>
    <WeaponForm v-if="creating && isWeapons" :initial-name="q" @close="creating = false" @saved="created" />
    <VehicleForm v-if="creating && !isWeapons" :initial-name="q" @close="creating = false" @saved="created" />
  </div>
</template>

<style scoped>
@import './page.css';
.head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
.head h1 { font-size: 40px; }
.tools { display: flex; gap: 8px; flex-wrap: wrap; }
.search { position: relative; }
.search .icon { position: absolute; left: 10px; top: 11px; color: var(--faint); }
.search .input { padding-left: 32px; width: 240px; }
.sel { width: 200px; }
.legend-toggle { display: flex; align-items: center; gap: 6px; color: var(--muted); cursor: pointer; padding: 0 4px; }
.legend-toggle input { accent-color: #facc15; }
.count { margin: 8px 0 14px; }
.link-btn { border: 0; background: none; padding: 0; color: var(--text); text-decoration: underline; cursor: pointer; font: inherit; }
@media (max-width: 640px) {
  .tools { width: 100%; }
  .search, .search .input, .sel { width: 100%; }
  .tools > .btn { width: 100%; justify-content: center; }
}
.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 14px; }
.tile { text-decoration: none; overflow: hidden; display: flex; flex-direction: column; transition: transform 0.15s, box-shadow 0.15s; }
.tile:hover { transform: translateY(-2px); box-shadow: 0 18px 48px rgba(0,0,0,0.55), 0 0 0 1px var(--pink); }
.img { aspect-ratio: 16 / 9; background: radial-gradient(ellipse at center, rgba(139, 92, 246, 0.18), rgba(0, 0, 0, 0.3) 70%); }
.info { padding: 10px 12px 12px; }
.info h3 { font-size: 21px; line-height: 1.1; }
.sub { color: var(--muted); font-size: 13px; margin-bottom: 8px; }
.mini { display: flex; flex-direction: column; gap: 4px; }
.mini div { display: grid; grid-template-columns: 82px 30px 1fr; align-items: center; gap: 6px; font-size: 11.5px; }
.mini span { display: flex; align-items: center; gap: 4px; font-family: var(--font-display); font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: var(--faint); }
.mini b { text-align: right; font-variant-numeric: tabular-nums; }
.mini i { position: relative; height: 3px; background: rgba(255,255,255,0.12); }
/* Wert des Basismodells */
.mini u { position: absolute; top: -3px; width: 3px; height: 9px; margin-left: -1.5px; background: #eee; outline: 1px solid #0b0a12; }
.mini em { display: block; height: 100%; background: #eee; }
.loc { margin-top: 8px; font-size: 12px; display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; }
.loc span { display: flex; align-items: center; gap: 4px; white-space: nowrap; }
.loc > span:last-child:not(:first-child) { margin-left: auto; }
</style>
