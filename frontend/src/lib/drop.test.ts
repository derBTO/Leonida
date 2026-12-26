import { describe, expect, it } from 'vitest'
import { DROP_NO_ACCESS, DROP_NO_FILE, dropProblem } from './drop'

const files = (n: number) => Object.assign(Array.from({ length: n }, () => new File(['x'], 'a.png')), { item: () => null }) as unknown as FileList

describe('dropProblem', () => {
  it('ist still, wenn eine Datei ankommt', () => {
    expect(dropProblem({ files: files(1), types: ['Files'] })).toBeNull()
  })
  it('meldet fehlende Freigabe, wenn der Browser Dateien ankündigt, aber keine liefert', () => {
    expect(dropProblem({ files: files(0), types: ['Files'] })).toBe(DROP_NO_ACCESS)
  })
  it('meldet Link/Text ohne Datei', () => {
    expect(dropProblem({ files: files(0), types: ['text/uri-list', 'text/plain'] })).toBe(DROP_NO_FILE)
    expect(dropProblem(null)).toBe(DROP_NO_FILE)
  })
})
