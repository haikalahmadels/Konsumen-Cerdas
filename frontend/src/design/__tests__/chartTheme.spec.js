import { describe, expect, it } from 'vitest'
import { chartTheme } from '@/design/chartTheme'

// Palette validated with the dataviz validator against our surfaces (#FFFFFF light, #16302C dark): ALL PASS.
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
  })

  it('takes grid, label and tooltip colours from the theme tokens', () => {
    const t = chartTheme(true)
    expect(t.grid).toBe('#2A4A44')
    expect(t.label).toBe('#9DB8B3')
    expect(t.tooltip).toEqual({ bg: '#16302C', text: '#E3F1EE' })
    expect(t.font.family).toBe('Plus Jakarta Sans')
  })

  it('no longer colours risk levels in charts (RiskBadge carries them)', () => {
    expect(chartTheme(false)).not.toHaveProperty('risk')
  })
})
