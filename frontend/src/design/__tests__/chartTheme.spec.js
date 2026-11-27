import { describe, expect, it } from 'vitest'
import { chartTheme } from '@/design/chartTheme'

describe('chartTheme', () => {
  it('uses the light risk shape colors', () => {
    expect(chartTheme(false).risk).toEqual({ rendah: '#4FB37A', sedang: '#E8B93A', tinggi: '#E98B4A' })
  })

  it('uses the dark risk shape colors', () => {
    expect(chartTheme(true).risk.tinggi).toBe('#F4A672')
  })

  it('has 5 series colors starting with the theme primary', () => {
    expect(chartTheme(false).series).toEqual(['#1F7A6C', '#E8B93A', '#6C8EBF', '#B07CC6', '#8FC9BC'])
    expect(chartTheme(true).series[0]).toBe('#5CC4B0')
  })

  it('takes grid and label colors from border and muted text', () => {
    const t = chartTheme(true)
    expect(t.grid).toBe('#2A4A44')
    expect(t.label).toBe('#9DB8B3')
    expect(t.font.family).toBe('Plus Jakarta Sans')
  })
})
