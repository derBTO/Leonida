<script setup lang="ts">
import { Github, Globe, KeyRound, Landmark, LogIn, LogOut, MapPin, Menu, Plus, Search, Settings, User, UserPlus, X } from 'lucide-vue-next'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useSession } from '../stores/session'
import { useUi } from '../stores/ui'

const session = useSession()
const ui = useUi()
const router = useRouter()
const route = useRoute()
/** offenes Aufklappmenü: Konto, „Neu“ oder (am Handy) das Hauptmenü */
const open = ref<'user' | 'new' | 'nav' | null>(null)
const toggle = (m: 'user' | 'new' | 'nav') => (open.value = open.value === m ? null : m)
watch(() => route.fullPath, () => (open.value = null))

const NEW_KINDS = [
  { kind: 'loot', label: 'Loot-Pin', icon: MapPin },
  { kind: 'poi', label: 'Ort (POI)', icon: Landmark },
  { kind: 'hint', label: 'Hinweis', icon: Search },
  { kind: 'roaming', label: 'Hinweis ohne festen Ort', icon: Globe },
] as const

/** Neu anlegen: zur Karte wechseln und dort mit Fadenkreuz setzen */
async function startNew(kind: 'loot' | 'poi' | 'hint' | 'roaming') {
  open.value = null
  if (route.name !== 'map' && route.name !== 'pin') await router.push('/')
  ui.requestNewPin(kind)
}

async function logout() {
  open.value = null
  try {
    await session.logout()
    ui.toast('Abgemeldet.')
    router.push('/')
  } catch (e) {
    ui.error(e)
  }
}

// Klick außerhalb schließt offene Menüs
const root = ref<HTMLElement | null>(null)
function onDown(e: PointerEvent) {
  if (open.value && root.value && !root.value.contains(e.target as Node)) open.value = null
}
onMounted(() => document.addEventListener('pointerdown', onDown))
onBeforeUnmount(() => document.removeEventListener('pointerdown', onDown))
</script>

<template>
  <header ref="root" class="app-header">
    <nav class="nav panel">
      <button class="burger" type="button" :aria-expanded="open === 'nav'" aria-label="Menü" @click="toggle('nav')">
        <X v-if="open === 'nav'" :size="20" /><Menu v-else :size="20" />
      </button>
      <RouterLink to="/" class="logo" aria-label="Leonida – Karte"><span class="grad-text">LEONIDA</span></RouterLink>
      <div class="links">
        <RouterLink to="/" class="link" :class="{ active: $route.name === 'map' || $route.name === 'pin' }">Karte</RouterLink>
        <RouterLink to="/waffen" class="link" active-class="active">Waffen</RouterLink>
        <RouterLink to="/fahrzeuge" class="link" active-class="active">Fahrzeuge</RouterLink>
        <RouterLink to="/puzzle" class="link" active-class="active">Puzzle</RouterLink>
        <div v-if="session.loggedIn" class="menu-wrap">
          <button class="link new" type="button" :aria-expanded="open === 'new'" @click="toggle('new')"><Plus :size="16" /> Neu</button>
          <div v-if="open === 'new'" class="menu panel left">
            <div class="menu-title">Neu anlegen</div>
            <button v-for="k in NEW_KINDS" :key="k.kind" type="button" @click="startNew(k.kind)"><component :is="k.icon" :size="15" /> {{ k.label }}</button>
          </div>
        </div>
      </div>
      <!-- Handy: Hauptmenü zum Aufklappen -->
      <div v-if="open === 'nav'" class="menu panel nav-menu">
        <RouterLink to="/" :class="{ active: $route.name === 'map' || $route.name === 'pin' }">Karte</RouterLink>
        <RouterLink to="/waffen" active-class="active">Waffen</RouterLink>
        <RouterLink to="/fahrzeuge" active-class="active">Fahrzeuge</RouterLink>
        <RouterLink to="/puzzle" active-class="active">Puzzle</RouterLink>
        <template v-if="session.loggedIn">
          <div class="menu-title">Neu anlegen</div>
          <button v-for="k in NEW_KINDS" :key="k.kind" type="button" @click="startNew(k.kind)"><component :is="k.icon" :size="15" /> {{ k.label }}</button>
        </template>
      </div>
    </nav>
    <div class="user panel">
      <button v-if="!session.loggedIn" class="btn ghost sm" type="button" aria-label="Anmelden" @click="ui.loginOpen = true"><LogIn :size="15" /> <span class="hide-sm">Anmelden</span></button>
      <div v-else class="menu-wrap">
        <button class="btn ghost sm" type="button" :aria-expanded="open === 'user'" aria-label="Konto" @click="toggle('user')"><User :size="15" /> <span class="hide-sm">{{ session.user!.username }}</span></button>
        <div v-if="open === 'user'" class="menu panel" @click="open = null">
          <div class="menu-title show-sm">{{ session.user!.username }}</div>
          <RouterLink v-if="session.isAdmin" :to="{ path: '/admin', query: { neu: '' } }"><UserPlus :size="15" /> Benutzer anlegen</RouterLink>
          <RouterLink v-if="session.isAdmin" to="/admin"><Settings :size="15" /> Verwaltung</RouterLink>
          <button type="button" @click="ui.passwordOpen = true"><KeyRound :size="15" /> Passwort ändern</button>
          <RouterLink to="/quellen">Quellen &amp; Lizenzen</RouterLink>
          <a href="https://github.com/derBTO/Leonida" target="_blank" rel="noopener"><Github :size="15" /> Leonida auf GitHub</a>
          <button type="button" @click="logout"><LogOut :size="15" /> Abmelden</button>
        </div>
      </div>
    </div>
  </header>
</template>

<style scoped>
.app-header {
  position: fixed; z-index: 1000; top: calc(12px + var(--safe-t)); left: calc(12px + var(--safe-l)); right: calc(12px + var(--safe-r));
  display: flex; justify-content: space-between; align-items: center; gap: 8px; pointer-events: none;
}
.nav, .user { pointer-events: auto; display: flex; align-items: center; height: var(--header-h); padding: 0 8px; gap: 2px; position: relative; }
.logo { font-family: var(--font-display); font-weight: 800; font-size: 26px; letter-spacing: 0.12em; text-decoration: none; padding: 0 12px 0 6px; white-space: nowrap; }
.links { display: flex; align-items: center; gap: 2px; }
.link { font-family: var(--font-display); font-weight: 600; font-size: 16px; letter-spacing: 0.08em; text-transform: uppercase; text-decoration: none; color: var(--muted); padding: 6px 10px; border-radius: 6px; white-space: nowrap; }
.link:hover { color: var(--text); }
.link.active { color: var(--text); box-shadow: inset 0 -2px 0 var(--pink); }
button.link { border: 0; background: none; cursor: pointer; display: flex; align-items: center; gap: 4px; }
.link.new { margin-left: 6px; color: var(--text); background: linear-gradient(90deg, rgba(255, 61, 139, 0.22), rgba(255, 138, 61, 0.22)); box-shadow: inset 0 0 0 1px rgba(255, 61, 139, 0.45); }
.link.new:hover, .link.new[aria-expanded='true'] { background: linear-gradient(90deg, rgba(255, 61, 139, 0.38), rgba(255, 138, 61, 0.38)); }
.burger { display: none; width: 38px; height: 38px; border: 0; background: none; color: var(--text); border-radius: 8px; cursor: pointer; align-items: center; justify-content: center; }
.burger:hover { background: var(--panel-hover); }
.menu-wrap { position: relative; }
.menu { position: absolute; right: 0; top: calc(100% + 10px); min-width: 210px; padding: 4px; display: flex; flex-direction: column; }
.menu.left { left: 0; right: auto; }
.menu a, .menu button { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border: 0; background: none; border-radius: 6px; text-decoration: none; cursor: pointer; text-align: left; }
.menu a:hover, .menu button:hover { background: var(--panel-hover); }
.menu-title { padding: 8px 10px 4px; font-family: var(--font-display); font-weight: 700; font-size: 12.5px; letter-spacing: 0.08em; text-transform: uppercase; color: var(--faint); }
.nav-menu { display: none; }
.show-sm { display: none; }
@media (max-width: 860px) {
  .app-header { top: calc(8px + var(--safe-t)); left: calc(8px + var(--safe-l)); right: calc(8px + var(--safe-r)); }
  .nav { flex: 1; min-width: 0; padding: 0 6px; }
  .burger { display: flex; }
  .links { display: none; }
  .logo { font-size: 22px; padding: 0 6px; letter-spacing: 0.1em; }
  .nav-menu { display: flex; position: absolute; left: 0; right: 0; top: calc(100% + 8px); max-height: calc(100dvh - var(--header-h) - 40px - var(--safe-t)); overflow-y: auto; }
  .nav-menu a, .nav-menu button { padding: 11px 12px; font-size: 15px; }
  .nav-menu > a { font-family: var(--font-display); font-weight: 600; font-size: 18px; letter-spacing: 0.08em; text-transform: uppercase; color: var(--muted); }
  .nav-menu > a.active { color: var(--text); box-shadow: inset 3px 0 0 var(--pink); }
  .hide-sm { display: none; }
  .show-sm { display: block; }
  .user { padding: 0 4px; }
  .user .btn { width: 40px; height: 40px; justify-content: center; padding: 0; }
}
</style>
