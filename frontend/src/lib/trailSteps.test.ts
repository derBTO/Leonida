import { describe, expect, it } from 'vitest'
import { draftPositions, mergeIndex, stepLabels } from './trailSteps'

const s = (branch: number | null, parallel = false) => ({ branch, parallel })

describe('trailSteps', () => {
  it('nummeriert Verzweigung und Zusammenführung wie der Server', () => {
    const steps = [s(null), s(0), s(1), s(1), s(null), s(null, true), s(null)]
    const pos = draftPositions(steps)
    expect(pos).toEqual([1, 2, 2, 3, 4, 4, 5])
    expect(stepLabels(pos.map((position, i) => ({ position, branch: steps[i].branch })))).toEqual(['1', 'A2', 'B2', 'B3', '4a', '4b', '5'])
    expect(mergeIndex(steps)).toBe(4)
  })

  it('erster Schritt nach der Zusammenführung ist nie parallel', () => {
    expect(draftPositions([s(0), s(1), s(null, true)])).toEqual([1, 1, 2])
    expect(mergeIndex([s(null), s(null)])).toBe(-1)
  })
})
