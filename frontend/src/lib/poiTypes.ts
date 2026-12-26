import type { PoiType } from '../api/types'

// Symbole: eigene Icons von BTO im Spielstil (public/icons, 64 px für Retina) als <img>,
// für Kategorien ohne eigenes Icon weiter Lucide (ISC-Lizenz) als SVG-Strings.
// Beides steckt im Feld svg (HTML), damit Karte, Liste und Editor es gleich einbinden.
// Ein Icon bringt Rahmen und Hintergrund selbst mit; CSS erkennt es an :has(img).
// BASE_URL: im Build liegt public/ unter /spa/ (Vite passt das nur in Templates selbst an, nicht in Strings)
export const icon = (name: string) => `<img src="${import.meta.env.BASE_URL}icons/${name}.webp" alt="" draggable="false">`
const svg = (inner: string) =>
  `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">${inner}</svg>`

/** Standardfarbe für Orte ohne eigene Farbe: Rosé wie die Kartensymbole im Spiel, Symbol schwarz */
export const POI_STANDARD = '#f2ceca'
export const POI_STANDARD_FG = '#141414'

/** Kategorien in der Reihenfolge der Filterliste. Orte in der Standardfarbe werden kleiner dargestellt. */
export const POI: Record<PoiType, { label: string; color: string; svg: string }> = {
  poi: { label: "POI Allgemein", color: '#3b82f6', svg: svg('<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>') },
  photo: { label: "Photo", color: '#e040fb', svg: svg('<path d="M13.997 4a2 2 0 0 1 1.76 1.05l.486.9A2 2 0 0 0 18.003 7H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1.997a2 2 0 0 0 1.759-1.048l.489-.904A2 2 0 0 1 10.004 4z"/><circle cx="12" cy="13" r="3"/>') },
  ammunation: { label: "Ammu-Nation", color: '#d6d2d6', svg: icon('ammunation') },
  bar: { label: "Bar", color: '#dfe6f7', svg: icon('bar') },
  gas_station: { label: "Tankstelle", color: '#9aa0a6', svg: icon('gas_station') },
  groceries: { label: "Lebensmittel", color: '#a8a8b2', svg: icon('groceries') },
  clothing: { label: "Kleidung", color: '#ccc6ca', svg: icon('clothing') },
  tattoo: { label: "Tattoo", color: POI_STANDARD, svg: svg('<path d="M15.707 21.293a1 1 0 0 1-1.414 0l-1.586-1.586a1 1 0 0 1 0-1.414l5.586-5.586a1 1 0 0 1 1.414 0l1.586 1.586a1 1 0 0 1 0 1.414z"/><path d="m18 13-1.375-6.874a1 1 0 0 0-.746-.776L3.235 2.028a1 1 0 0 0-1.207 1.207L5.35 15.879a1 1 0 0 0 .776.746L13 18"/><path d="m2.3 2.3 7.286 7.286"/><circle cx="11" cy="11" r="2"/>') },
  garage: { label: "Garage", color: '#8b5cf6', svg: svg('<path d="M18 21V10a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1v11"/><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 1.132-1.803l7.95-3.974a2 2 0 0 1 1.837 0l7.948 3.974A2 2 0 0 1 22 8z"/><path d="M6 13h12"/><path d="M6 17h12"/>') },
  tuning: { label: "Auto-Tuning", color: '#e6e6e6', svg: icon('tuning') },
  barber: { label: "Frisör", color: '#e2d6da', svg: icon('barber') },
  pay_and_spray: { label: "Pay & Spray", color: '#d3c0c4', svg: icon('pay_and_spray') },
  workshop: { label: "Autowerkstatt", color: '#f97316', svg: svg('<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.106-3.105c.32-.322.863-.22.983.218a6 6 0 0 1-8.259 7.057l-7.91 7.91a1 1 0 0 1-2.999-3l7.91-7.91a6 6 0 0 1 7.057-8.259c.438.12.54.662.219.984z"/>') },
  airport: { label: "Flughafen", color: POI_STANDARD, svg: svg('<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>') },
  harbor: { label: "Hafen", color: '#a6a0c4', svg: icon('harbor') },
  military: { label: "Militär", color: POI_STANDARD, svg: svg('<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>') },
  restaurant: { label: "Restaurant", color: '#b8c3cd', svg: icon('restaurant') },
  apartment: { label: "Wohnung", color: '#dd8fbb', svg: icon('apartment') },
  race: { label: "Rennen", color: '#22c55e', svg: svg('<path d="M4 22V4a1 1 0 0 1 .4-.8A6 6 0 0 1 8 2c3 0 5 2 7.333 2q2 0 3.067-.8A1 1 0 0 1 20 4v10a1 1 0 0 1-.4.8A6 6 0 0 1 16 16c-3 0-5-2-8-2a6 6 0 0 0-4 1.528"/>') },
  bus_stop: { label: "Bushaltestelle", color: '#c9c6d6', svg: icon('bus_stop') },
  train_stop: { label: "Bahnhaltestelle", color: POI_STANDARD, svg: svg('<path d="M8 3.1V7a4 4 0 0 0 8 0V3.1"/><path d="m9 15-1-1"/><path d="m15 15 1-1"/><path d="M9 19c-2.8 0-5-2.2-5-5v-4a8 8 0 0 1 16 0v4c0 2.8-2.2 5-5 5Z"/><path d="m8 19-2 3"/><path d="m16 19 2 3"/>') },
  fast_food: { label: "Fast Food", color: '#d6d7dc', svg: icon('fast_food') },
  gym: { label: "Fitnessstudio", color: '#9e9db0', svg: icon('gym') },
  electronics: { label: "Elektronik", color: '#f0ebe8', svg: icon('electronics') },
  pawn_shop: { label: "Pfandleihhaus", color: '#dbe5dc', svg: icon('pawn_shop') },
  shoes: { label: "Schuhe", color: '#ecd7d3', svg: icon('shoes') },
  liquor: { label: "Spirituosen", color: '#e1e4ee', svg: icon('liquor') },
  hospital: { label: "Krankenhaus", color: '#e8505b', svg: icon('hospital') },
  bike_tuning: { label: "Motorrad-Tuning", color: '#e6e6e6', svg: icon('bike_tuning') },
  jeweler: { label: "Juwelier", color: POI_STANDARD, svg: svg('<path d="M10.5 3 8 9l4 13 4-13-2.5-6"/><path d="M17 3a2 2 0 0 1 1.6.8l3 4a2 2 0 0 1 .013 2.382l-7.99 10.986a2 2 0 0 1-3.247 0l-7.99-10.986A2 2 0 0 1 2.4 7.8l2.998-3.997A2 2 0 0 1 7 3z"/><path d="M2 9h20"/>') },
  airplane: { label: "Flugzeug", color: '#c3cddc', svg: icon('airplane') },
  helicopter: { label: "Hubschrauber", color: '#c7cbd6', svg: icon('helicopter') },
  stunt_jump: { label: "Stuntsprung", color: '#ead2b8', svg: icon('stunt_jump') },
}

export const POI_ORDER: PoiType[] = [
  'poi', 'photo', 'ammunation', 'bar', 'restaurant', 'fast_food', 'groceries', 'liquor', 'clothing', 'shoes', 'electronics', 'pawn_shop', 'jeweler',
  'barber', 'tattoo', 'gym', 'hospital', 'gas_station', 'garage', 'tuning', 'bike_tuning', 'pay_and_spray', 'workshop', 'apartment',
  'airport', 'airplane', 'helicopter', 'harbor', 'military', 'race', 'stunt_jump', 'bus_stop', 'train_stop',
]

/** hat die Kategorie ein eigenes Icon (Bild statt Symbol im Farbquadrat)? */
export const hasIcon = (t: PoiType) => POI[t].svg.startsWith('<img')
export const isProminent = (t: PoiType) => hasIcon(t) || POI[t].color !== POI_STANDARD

/** Symbolfarbe passend zum Hintergrund (schwarz auf Rosé, sonst weiß) */
export const poiFg = (t: PoiType) => (POI[t].color === POI_STANDARD ? POI_STANDARD_FG : '#fff')
/** Style-Variablen für Kategorie-Symbole: --c Hintergrund, --fg Symbol */
export const poiStyle = (t: PoiType) => ({ '--c': POI[t].color, '--fg': poiFg(t) })
