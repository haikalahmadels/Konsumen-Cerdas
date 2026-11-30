import { describe, expect, it } from 'vitest'
import { chartTheme } from '@/design/chartTheme'
import { contrastRatio } from '@/design/contrast'
import { dark } from '@/design/tokens'

// Palette validated with the dataviz validator; the series are re-checked below against the dark surface.
describe('chartTheme', () => {
  it('uses the validated series, readable on the dark surface', () => {
    const t = chartTheme()
    expect(t.series).toEqual(['#338ced', '#e76624'])
    expect(t.single).toBe('#338ced')
    for (const c of t.series) expect(contrastRatio(c, dark.surface)).toBeGreaterThanOrEqual(3)
  })

  it('takes grid, label and tooltip colours from the theme tokens', () => {
    const t = chartTheme()
    expect(t.grid).toBe(dark.border)
    expect(t.label).toBe(dark['text-muted'])
    expect(t.tooltip).toEqual({ bg: dark.surface, text: dark.text })
    expect(t.font.family).toBe('Plus Jakarta Sans')
  })
})
