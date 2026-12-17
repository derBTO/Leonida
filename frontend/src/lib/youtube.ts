/** YouTube-Links erkennen (wie App\Support\YouTube im Backend) – für die Anzeige im Editor. */
export function parseYouTube(input: string): { id: string; start: number | null } | null {
  const raw = input.trim()
  if (/^[\w-]{11}$/.test(raw)) return { id: raw, start: null }
  let url: URL
  try {
    url = new URL(/^https?:\/\//i.test(raw) ? raw : `https://${raw}`)
  } catch {
    return null
  }
  const host = url.hostname.toLowerCase().replace(/^(www\.|m\.|music\.)/, '')
  let id: string | null = null
  if (host === 'youtu.be') id = url.pathname.replace(/^\/|\/$/g, '')
  else if (host === 'youtube.com' || host === 'youtube-nocookie.com') {
    const m = url.pathname.match(/^\/(shorts|embed|live|v)\/([^/?]+)/)
    id = m ? m[2] : url.pathname === '/watch' ? url.searchParams.get('v') : null
  }
  if (!id || !/^[\w-]{11}$/.test(id)) return null
  const t = url.searchParams.get('t') ?? url.searchParams.get('start')
  let start: number | null = null
  if (t && /^\d+$/.test(t)) start = Number(t) || null
  else if (t) {
    const m = t.match(/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/)
    if (m) start = Number(m[1] ?? 0) * 3600 + Number(m[2] ?? 0) * 60 + Number(m[3] ?? 0) || null
  }
  return { id, start }
}
