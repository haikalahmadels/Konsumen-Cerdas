import { describe, expect, it } from 'vitest'
import { levelFromScore, RISK_META } from '@/design/risk'

describe('levelFromScore (PRD §7.3)', () => {
  it.each([
    [0, 'rendah'],
    [30, 'rendah'],
    [30.5, 'sedang'],
    [60, 'sedang'],
    [60.01, 'tinggi'],
    [100, 'tinggi'],
  ])('%s → %s', (score, level) => {
    expect(levelFromScore(score)).toBe(level)
  })
})

describe('RISK_META', () => {
  it('labels each level and points at its token', () => {
    expect(RISK_META.rendah.label).toBe('Risiko Rendah')
    expect(RISK_META.sedang.label).toBe('Risiko Sedang')
    expect(RISK_META.tinggi.label).toBe('Risiko Tinggi')
    expect(RISK_META.tinggi.cssVar).toBe('--risk-high')
  })
})
