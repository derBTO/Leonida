/**
 * Mod-Kategorien bei Waffen (fest verbaute Aufsätze, v. a. Unique-Waffen) in fester Anzeige-Reihenfolge
 * von links nach rechts wie im Spiel; Symbole von BTO in public/icons/mods/.
 */
export type WeaponMod = 'barrel' | 'foregrip' | 'light' | 'magazine' | 'suppressor' | 'optic' | 'stock'
export const MODS: { key: WeaponMod; label: string }[] = [
  { key: 'barrel', label: 'Lauf' },
  { key: 'foregrip', label: 'Vordergriff' },
  { key: 'light', label: 'Lampe' },
  { key: 'magazine', label: 'Magazin' },
  { key: 'suppressor', label: 'Schalldämpfer' },
  { key: 'optic', label: 'Visier' },
  { key: 'stock', label: 'Schaft' },
]
export const modIcon = (m: WeaponMod) => `${import.meta.env.BASE_URL}icons/mods/${m}.webp`
/** in fester Reihenfolge, Unbekanntes raus */
export const sortMods = (mods: readonly string[] | null | undefined) => MODS.filter((m) => mods?.includes(m.key))
