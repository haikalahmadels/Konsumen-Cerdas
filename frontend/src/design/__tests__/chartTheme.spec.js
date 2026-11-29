import { describe, expect, it } from 'vitest'
import { chartTheme } from '@/design/chartTheme'
import { contrastRatio } from '@/design/contrast'
import { dark } from '@/design/tokens'

// Palette validated with the dataviz validator; the dark steps are re-checked below against the current dark surface.
describe('chartTheme', () => {
  it('uses the validated light series', () => {
    const t = chartTheme(false)
    expect(t.series).toEqual(['#257de0', '#f47230'])
    expect(t.single).toBe('#257de0')
  })

  it('uses the dark steps of the same hues', () => {
    const t = chartTheme(true)
    expect(t.series).toEqual(['#338ced', '#e76624'])
    expect(t.single).toBe('#338ced')
    for (const c of t.series) expect(contrastRatio(c, dark.surface)).toBeGreaterThanOrEqual(3)
  })

  it('takes grid, label and tooltip colours from the theme tokens', () => {
    const t = chartTheme(true)
    expect(t.grid).toBe(dark.border)
    expect(t.label).toBe(dark['text-muted'])
    expect(t.tooltip).toEqual({ bg: dark.surface, text: dark.text })
    expect(t.font.family).toBe('Plus Jakarta Sans')
  })

  it('no longer colours risk levels in charts (RiskBadge carries them)', () => {
    expect(chartTheme(false)).not.toHaveProperty('risk')
  })
})
