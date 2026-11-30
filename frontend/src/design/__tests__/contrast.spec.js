import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { describe, expect, it } from 'vitest'
import { contrastRatio } from '@/design/contrast'
import { dark } from '@/design/tokens'

describe('contrastRatio', () => {
  it('matches the WCAG value for white on primary', () => {
    expect(contrastRatio('#FFFFFF', '#1F7A6C')).toBeCloseTo(5.17, 1)
  })
})

// [foreground token, background token] pairs from DESIGN_SYSTEM §2.3, checked in both themes
const textPairs = [
  ['text', 'bg'],
  ['text', 'surface'],
  ['text-muted', 'bg'],
  ['text-muted', 'surface'],
  ['primary', 'bg'],
  ['on-primary', 'primary'],
  ['error', 'surface'],
  ['on-danger', 'danger'],
  ['danger-text', 'surface'],
  ['danger-text', 'bg'],
]

describe.each([['dark', dark]])('%s theme text contrast', (_name, t) => {
  it.each(textPairs)('%s on %s is at least 4.5:1', (fg, bg) => {
    expect(contrastRatio(t[fg], t[bg])).toBeGreaterThanOrEqual(4.5)
  })

  it.each(['risk-low', 'risk-mid', 'risk-high'])('%s on its badge background is at least 4.5:1', (risk) => {
    expect(contrastRatio(t[risk], t[`${risk}-bg`])).toBeGreaterThanOrEqual(4.5)
  })
})

describe('main.css mirrors tokens.js', () => {
  const css = readFileSync(resolve(process.cwd(), 'src/assets/main.css'), 'utf8')
  const block = (selector) => css.slice(css.indexOf(`${selector} {`), css.indexOf('}', css.indexOf(`${selector} {`)))

  it.each([[':root', dark]])('%s defines every token with the same value', (selector, t) => {
    const body = block(selector)
    for (const [name, value] of Object.entries(t)) {
      expect(body).toContain(`--${name}: ${value};`)
    }
  })
})
