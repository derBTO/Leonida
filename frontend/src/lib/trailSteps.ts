/**
 * Schrittnummern und Stränge verzweigter Puzzle (gleiche Regeln wie TrailController::syncSteps):
 * - Gemeinsame Schritte (branch = null) zählen 1, 2, 3 …
 * - Jeder Strang zählt ab dem letzten gemeinsamen Schritt weiter und trägt seinen Buchstaben: A4, B4 …
 * - Gemeinsame Schritte nach den Strängen führen sie wieder zusammen und zählen nach dem längsten Strang
   weiter (A3, B3, B4 → 5).
 * - Parallele Schritte (gleiche Nummer im selben Strang) bekommen a, b, … angehängt: 3a, 3b, A4a.
 */
export const BRANCH_LETTERS = ['A', 'B', 'C', 'D']
export const MAX_BRANCHES = BRANCH_LETTERS.length
export const branchLetter = (b: number | null | undefined) => (b == null ? '' : BRANCH_LETTERS[b] ?? '?')

/** Nummern aus dem Editor-Entwurf (parallel = gleiche Nummer wie der vorige Schritt desselben Strangs). */
export function draftPositions(steps: { branch: number | null; parallel: boolean }[]): number[] {
  let common = 0
  let merged = false
  const last = new Map<number, number>()
  return steps.map((s) => {
    const b = s.branch
    const merge = b == null && last.size > 0 && !merged
    const prev = merge ? Math.max(...last.values()) : b == null ? common : (last.get(b) ?? common)
    const first = merge || (b == null ? common === 0 : !last.has(b))
    merged = merged || merge
    const pos = s.parallel && !first ? prev : prev + 1
    if (b == null) common = pos
    else last.set(b, pos)
    return pos
  })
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
