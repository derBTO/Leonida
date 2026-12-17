/**
 * Videos für Hinweis-Schritte im Browser vorbereiten: prüfen, ob der Browser das Video abspielen
 * kann (auf dem Server gibt es kein ffmpeg zum Umwandeln), Länge ermitteln und ein Vorschaubild
 * aus dem Video erzeugen.
 */

export const VIDEO_TYPES = ['video/mp4', 'video/webm']
export const UNSUPPORTED_VIDEO =
  'Dieses Videoformat spielen nicht alle Browser ab. Bitte als MP4 (H.264) oder WebM speichern – am iPhone z. B. unter Einstellungen → Kamera → Formate „Maximale Kompatibilität“ wählen.'

export function isVideoFile(file: File): boolean {
  return file.type.startsWith('video/') || /\.(mp4|m4v|webm|mov)$/i.test(file.name)
}

export interface PreparedVideo {
  poster: Blob
  duration: number
}

/** Wartet auf ein Ereignis des Videos, höchstens `ms` Millisekunden. */
function once(video: HTMLVideoElement, event: string, ms: number): Promise<boolean> {
  return new Promise((resolve) => {
    const timer = setTimeout(() => done(false), ms)
    const ok = () => done(true)
    const fail = () => done(false)
    function done(result: boolean) {
      clearTimeout(timer)
      video.removeEventListener(event, ok)
      video.removeEventListener('error', fail)
      resolve(result)
    }
    video.addEventListener(event, ok, { once: true })
    video.addEventListener('error', fail, { once: true })
  })
}

/** Ersatz-Vorschaubild, falls der Browser kein Bild aus dem Video liefert: dunkel mit ▶ */
function fallbackPoster(width: number, height: number): HTMLCanvasElement {
  const canvas = document.createElement('canvas')
  const scale = Math.min(1, 1280 / Math.max(width || 1280, height || 720))
  canvas.width = Math.round((width || 1280) * scale)
  canvas.height = Math.round((height || 720) * scale)
  const ctx = canvas.getContext('2d')!
  ctx.fillStyle = '#16141f'
  ctx.fillRect(0, 0, canvas.width, canvas.height)
  const r = Math.min(canvas.width, canvas.height) / 6
  ctx.fillStyle = '#ffffff'
  ctx.beginPath()
  ctx.moveTo(canvas.width / 2 - r * 0.6, canvas.height / 2 - r)
  ctx.lineTo(canvas.width / 2 + r, canvas.height / 2)
  ctx.lineTo(canvas.width / 2 - r * 0.6, canvas.height / 2 + r)
  ctx.closePath()
  ctx.fill()
  return canvas
}

/**
 * Lädt das Video lokal, prüft Format und Länge und macht ein Vorschaubild (Bild bei ~0,5 s).
 * Das Video-Element hängt dafür kurz unsichtbar im Dokument (Safari lädt sonst nicht immer);
 * alle Schritte haben Zeitlimits, damit nichts hängen bleibt. Liefert der Browser kein Bild,
 * gibt es ein schlichtes Ersatz-Vorschaubild.
 */
export async function prepareVideo(file: File, maxMb: number, maxSeconds: number): Promise<PreparedVideo> {
  if (!VIDEO_TYPES.includes(file.type)) throw new Error(UNSUPPORTED_VIDEO)
  if (file.size > maxMb * 1024 * 1024) {
    throw new Error(`Das Video ist größer als ${maxMb} MB (${(file.size / 1048576).toFixed(0)} MB). Bitte verkleinern (scripts/video-shrink.sh) oder als YouTube-Link einbinden.`)
  }
  const url = URL.createObjectURL(file)
  const video = document.createElement('video')
  video.muted = true
  video.defaultMuted = true
  video.playsInline = true
  video.setAttribute('muted', '')
  video.setAttribute('playsinline', '')
  video.preload = 'auto'
  video.style.cssText = 'position:fixed;left:-9999px;top:0;width:2px;height:2px;opacity:0;pointer-events:none'
  document.body.appendChild(video)
  try {
    const meta = once(video, 'loadedmetadata', 15000)
    video.src = url
    video.load()
    if (!(await meta)) throw new Error(UNSUPPORTED_VIDEO)
    // nicht dekodierbares Bild (z. B. HEVC in Chrome) → keine Bildgröße
    if (!video.videoWidth || !video.videoHeight) throw new Error(UNSUPPORTED_VIDEO)
    const duration = Number.isFinite(video.duration) ? video.duration : 0
    if (duration > maxSeconds) throw new Error(`Das Video ist länger als ${maxSeconds} Sekunden. Bitte kürzen (scripts/video-shrink.sh --von/--bis) oder als YouTube-Link einbinden.`)

    let canvas: HTMLCanvasElement | null = null
    const seeked = once(video, 'seeked', 5000)
    video.currentTime = duration ? Math.min(0.5, duration / 10) : 0.01
    if (await seeked) {
      try {
        canvas = document.createElement('canvas')
        const scale = Math.min(1, 1280 / Math.max(video.videoWidth, video.videoHeight))
        canvas.width = Math.round(video.videoWidth * scale)
        canvas.height = Math.round(video.videoHeight * scale)
        canvas.getContext('2d')!.drawImage(video, 0, 0, canvas.width, canvas.height)
      } catch {
        canvas = null
      }
    }
    canvas ??= fallbackPoster(video.videoWidth, video.videoHeight)
    const poster = await new Promise<Blob>((resolve, reject) =>
      canvas!.toBlob((b) => (b ? resolve(b) : reject(new Error('Vorschaubild konnte nicht erzeugt werden.'))), 'image/jpeg', 0.85),
    )
    return { poster, duration }
  } finally {
    video.removeAttribute('src')
    video.load()
    video.remove()
    URL.revokeObjectURL(url)
  }
}

/** 75 → „1:15“ */
export function formatDuration(seconds: number | null | undefined): string {
  if (seconds == null) return ''
  const s = Math.round(seconds)
  return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`
}
