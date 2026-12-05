/**
 * Wortweiser Textvergleich für die Freigabe von Textkorrekturen (alt/neu).
 * Gleicher Anfang und gleiches Ende werden vorab abgeschnitten, nur der geänderte Mittelteil
 * wird per LCS verglichen – Korrekturen ändern meist nur wenige Wörter.
 */
export interface DiffPart { type: 'same' | 'del' | 'add'; text: string }

/** Wörter, Leerraum und Satzzeichen als eigene Teile, damit „Zetel,“ → „Zettel,“ nur das Wort markiert */
export function tokenize(text: string): string[] {
  return text.match(/[\p{L}\p{N}_'’-]+|\s+|[^\p{L}\p{N}_\s]/gu) ?? []
}

/** Mittelteile länger als dies werden nicht mehr fein verglichen (ganz alt raus, ganz neu rein) */
const MAX_CELLS = 4_000_000

export function wordDiff(oldText: string, newText: string): DiffPart[] {
  const a = tokenize(oldText)
  const b = tokenize(newText)
  let start = 0
  while (start < a.length && start < b.length && a[start] === b[start]) start++
  let endA = a.length
  let endB = b.length
  while (endA > start && endB > start && a[endA - 1] === b[endB - 1]) {
    endA--
    endB--
  }
  const parts: DiffPart[] = []
  const push = (type: DiffPart['type'], text: string) => {
    if (!text) return
    const last = parts[parts.length - 1]
    if (last && last.type === type) last.text += text
    else parts.push({ type, text })
  }
  push('same', a.slice(0, start).join(''))
  const midA = a.slice(start, endA)
  const midB = b.slice(start, endB)
  if (midA.length * midB.length > MAX_CELLS) {
    push('del', midA.join(''))
    push('add', midB.join(''))
  } else {
    // LCS-Tabelle von hinten, dann vorwärts ablesen
    const n = midA.length
    const m = midB.length
    const dp: Uint32Array[] = Array.from({ length: n + 1 }, () => new Uint32Array(m + 1))
    for (let i = n - 1; i >= 0; i--) {
      for (let j = m - 1; j >= 0; j--) {
        dp[i][j] = midA[i] === midB[j] ? dp[i + 1][j + 1] + 1 : Math.max(dp[i + 1][j], dp[i][j + 1])
      }
    }
    let i = 0
    let j = 0
    while (i < n && j < m) {
      if (midA[i] === midB[j]) {
        push('same', midA[i])
        i++
        j++
      } else if (dp[i + 1][j] >= dp[i][j + 1]) push('del', midA[i++])
      else push('add', midB[j++])
    }
    while (i < n) push('del', midA[i++])
    while (j < m) push('add', midB[j++])
  }
  push('same', a.slice(endA).join(''))
  return parts
}
