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

/** Lädt das Video lokal, prüft Format und Länge und macht ein Vorschaubild (Bild bei ~0,5 s). */
export async function prepareVideo(file: File, maxMb: number, maxSeconds: number): Promise<PreparedVideo> {
  if (!VIDEO_TYPES.includes(file.type)) throw new Error(UNSUPPORTED_VIDEO)
  if (file.size > maxMb * 1024 * 1024) throw new Error(`Das Video ist größer als ${maxMb} MB. Bitte kürzen oder stärker komprimieren.`)
  const url = URL.createObjectURL(file)
  const video = document.createElement('video')
  video.muted = true
  video.playsInline = true
  video.preload = 'auto'
  try {
    await new Promise<void>((resolve, reject) => {
      video.onloadeddata = () => resolve()
      video.onerror = () => reject(new Error(UNSUPPORTED_VIDEO))
      video.src = url
    })
    // Nur Ton oder nicht dekodierbares Bild (z. B. HEVC in Chrome) → keine Bildgröße
    if (!video.videoWidth || !video.videoHeight) throw new Error(UNSUPPORTED_VIDEO)
    const duration = video.duration
    if (Number.isFinite(duration) && duration > maxSeconds) throw new Error(`Das Video ist länger als ${maxSeconds} Sekunden.`)
    const at = Number.isFinite(duration) ? Math.min(0.5, duration / 10) : 0
    if (at > 0) {
      await new Promise<void>((resolve) => {
        video.onseeked = () => resolve()
        video.currentTime = at
      })
    }
    const canvas = document.createElement('canvas')
    canvas.width = video.videoWidth
    canvas.height = video.videoHeight
    canvas.getContext('2d')!.drawImage(video, 0, 0)
    const poster = await new Promise<Blob>((resolve, reject) =>
      canvas.toBlob((b) => (b ? resolve(b) : reject(new Error('Vorschaubild konnte nicht erzeugt werden.'))), 'image/jpeg', 0.85),
    )
    return { poster, duration: Number.isFinite(duration) ? duration : 0 }
  } finally {
    video.removeAttribute('src')
    video.load()
    URL.revokeObjectURL(url)
  }
}

/** 75 → „1:15“ */
export function formatDuration(seconds: number | null | undefined): string {
  if (seconds == null) return ''
  const s = Math.round(seconds)
  return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`
}
