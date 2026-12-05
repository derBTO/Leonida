import { describe, expect, it } from 'vitest'
import { wordDiff } from './wordDiff'

describe('wordDiff', () => {
  it('markiert nur das geänderte Wort', () => {
    expect(wordDiff('Der Zetel leigt auf dem Tresen.', 'Der Zettel liegt auf dem Tresen.')).toEqual([
      { type: 'same', text: 'Der ' },
      { type: 'del', text: 'Zetel' },
      { type: 'add', text: 'Zettel' },
      { type: 'same', text: ' ' },
      { type: 'del', text: 'leigt' },
      { type: 'add', text: 'liegt' },
      { type: 'same', text: ' auf dem Tresen.' },
    ])
  })

  it('erkennt eingefügte Satzzeichen und unveränderte Texte', () => {
    expect(wordDiff('Hallo Welt', 'Hallo, Welt')).toEqual([
      { type: 'same', text: 'Hallo' },
      { type: 'add', text: ',' },
      { type: 'same', text: ' Welt' },
    ])
    expect(wordDiff('gleich', 'gleich')).toEqual([{ type: 'same', text: 'gleich' }])
  })

  it('setzt alt und neu wieder zusammen', () => {
    const a = 'Die Entscheidnug fällt am Revier, nicht am Hafen.'
    const b = 'Die Entscheidung fällt auf dem Revier – nicht am Hafen!'
    const parts = wordDiff(a, b)
    expect(parts.filter((p) => p.type !== 'add').map((p) => p.text).join('')).toBe(a)
    expect(parts.filter((p) => p.type !== 'del').map((p) => p.text).join('')).toBe(b)
  })
})
