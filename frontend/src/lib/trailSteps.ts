/**
 * Schrittnummern verzweigter Puzzle (gleiche Regeln wie Trail::positions im Backend):
 * - Gemeinsame Schritte zählen 1, 2, 3 …; die Verzweigung selbst bekommt die nächste Nummer (z. B. 3).
 * - Jeder Strang zählt eigenständig ab 1 und trägt seinen Buchstaben: A1, A2 … B1 …
 * - Nach der Zusammenführung geht es mit der Nummer nach der Verzweigung weiter (4), egal wie lang die Stränge sind.
 * - Parallele Schritte (gleiche Nummer im selben Abschnitt) bekommen a, b, … angehängt: 3a, 3b, A1a.
 */
export const BRANCH_LETTERS = ['A', 'B', 'C', 'D']
export const MAX_BRANCHES = BRANCH_LETTERS.length
export const branchLetter = (b: number | null | undefined) => (b == null ? '' : BRANCH_LETTERS[b] ?? '?')

/** Nummern aus dem Editor-Entwurf (parallel = gleiche Nummer wie der vorige Schritt desselben Abschnitts). */
export function draftPositions(steps: { branch: number | null; parallel: boolean }[]): number[] {
  let common = 0
  let fork: number | null = null
  let merged = false
  const last = new Map<number, number>()
  return steps.map((s) => {
    const b = s.branch
    let prev: number
    let first: boolean
    if (b == null) {
      first = common === 0
      if (last.size > 0 && !merged) {
        // Zusammenführung: weiter nach der Nummer der Verzweigung
        merged = true
        common = fork ?? common
        first = true
      }
      prev = common
    } else {
      fork ??= common + 1
      prev = last.get(b) ?? 0
      first = !last.has(b)
    }
    const pos = s.parallel && !first ? prev : prev + 1
    if (b == null) common = pos
    else last.set(b, pos)
    return pos
  })
}

/** Nummer der Verzweigung: nach dem letzten gemeinsamen Schritt davor (ohne gemeinsamen Anfang 1) */
export function forkNumber(steps: { branch: number | null; position: number }[]): number {
  const firstBranch = steps.findIndex((s) => s.branch != null)
  const before = (firstBranch < 0 ? steps : steps.slice(0, firstBranch)).filter((s) => s.branch == null)
  return Math.max(0, ...before.map((s) => s.position)) + 1
}

/** Reihenfolge entlang eines Wegs: aufeinanderfolgende Schritte mit gleicher Nummer und gleichem Abschnitt teilen sich einen Rang */
export function pathRanks<T extends { id: number; branch: number | null; position: number }>(path: T[]): Map<number, number> {
  const ranks = new Map<number, number>()
  let rank = -1
  let key = ''
  for (const s of path) {
    const k = `${s.branch}:${s.position}`
    if (k !== key) {
      rank++
      key = k
    }
    ranks.set(s.id, rank)
  }
  return ranks
}

/** Anzeige-Bezeichnungen zu Nummer und Strang, z. B. ['1', '2a', '2b', 'A3', 'B3']. */
export function stepLabels(steps: { position: number; branch: number | null }[]): string[] {
  return steps.map((s, i) => {
    const same = steps.filter((x) => x.position === s.position && x.branch === s.branch)
    const nth = steps.slice(0, i).filter((x) => x.position === s.position && x.branch === s.branch).length
    return `${branchLetter(s.branch)}${s.position}${same.length > 1 ? String.fromCharCode(97 + nth) : ''}`
  })
}

/** Schritte eines Wegs: gemeinsamer Teil plus ein Strang (branch = null: nur der gemeinsame Teil). */
export function pathSteps<T extends { branch: number | null }>(steps: T[], branch: number | null): T[] {
  return steps.filter((s) => s.branch == null || s.branch === branch)
}

/** Index des ersten gemeinsamen Schritts nach den Strängen (Zusammenführung), sonst -1 */
export function mergeIndex(steps: { branch: number | null }[]): number {
  const firstBranch = steps.findIndex((s) => s.branch != null)
  if (firstBranch < 0) return -1
  return steps.findIndex((s, i) => i > firstBranch && s.branch == null)
}
