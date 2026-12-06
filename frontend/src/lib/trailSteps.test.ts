import { describe, expect, it } from 'vitest'
import { draftPositions, forkNumber, mergeIndex, pathRanks, stepLabels } from './trailSteps'

const s = (branch: number | null, parallel = false) => ({ branch, parallel })

describe('trailSteps', () => {
  it('nummeriert Verzweigung und Zusammenführung wie der Server', () => {
    const steps = [s(null), s(0), s(1), s(1), s(null), s(null, true), s(null)]
    const pos = draftPositions(steps)
    // 1, Verzweigung 2, A1 | B1 B2, danach 3
    expect(pos).toEqual([1, 1, 1, 2, 3, 3, 4])
    const numbered = pos.map((position, i) => ({ id: i, position, branch: steps[i].branch }))
    expect(stepLabels(numbered)).toEqual(['1', 'A1', 'B1', 'B2', '3a', '3b', '4'])
    expect(mergeIndex(steps)).toBe(4)
    expect(forkNumber(numbered)).toBe(2)
    // Weg B: 1 → B1 → B2 → 3a/3b → 4
    expect([...pathRanks(numbered.filter((s) => s.branch !== 0)).values()]).toEqual([0, 1, 2, 3, 3, 4])
  })

  it('erster Schritt nach der Zusammenführung ist nie parallel', () => {
    expect(draftPositions([s(0), s(1), s(null, true)])).toEqual([1, 1, 2])
    expect(draftPositions([s(null), s(null), s(0), s(0), s(1), s(1), s(1), s(1), s(null)])).toEqual([1, 2, 1, 2, 1, 2, 3, 4, 4])
    expect(mergeIndex([s(null), s(null)])).toBe(-1)
  })
})
