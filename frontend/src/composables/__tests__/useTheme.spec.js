import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

let mediaListeners = []
let systemDark = false

function mockMatchMedia() {
  window.matchMedia = vi.fn().mockImplementation(() => ({
    get matches() {
      return systemDark
    },
    addEventListener: (_type, fn) => mediaListeners.push(fn),
    removeEventListener: () => {},
  }))
}

async function freshTheme() {
  vi.resetModules()
  const mod = await import('@/composables/useTheme')
  return mod.useTheme()
}

beforeEach(() => {
  mediaListeners = []
  systemDark = false
  localStorage.clear()
  document.documentElement.className = ''
  mockMatchMedia()
})

afterEach(() => vi.restoreAllMocks())

describe('useTheme', () => {
  it('setMode("dark") adds the dark class and stores the choice', async () => {
    const theme = await freshTheme()
    theme.setMode('dark')
    expect(document.documentElement.classList.contains('dark')).toBe(true)
    expect(localStorage.getItem('kc-theme')).toBe('dark')
  })

  it('starts in light when "light" is stored', async () => {
    localStorage.setItem('kc-theme', 'light')
    systemDark = true
    const theme = await freshTheme()
    expect(theme.mode.value).toBe('light')
    expect(document.documentElement.classList.contains('dark')).toBe(false)
  })

  it('defaults to dark when nothing is stored, even on a light system', async () => {
    systemDark = false
    const theme = await freshTheme()
    expect(theme.mode.value).toBe('dark')
    expect(document.documentElement.classList.contains('dark')).toBe(true)
  })

  it('falls back to dark when localStorage throws', async () => {
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
      throw new Error('blocked')
    })
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
      throw new Error('blocked')
    })
    const theme = await freshTheme()
    expect(theme.mode.value).toBe('dark')
    expect(() => theme.setMode('dark')).not.toThrow()
    expect(theme.isDark.value).toBe(true)
  })

  it('tracks live system changes while in system mode', async () => {
    const theme = await freshTheme()
    theme.setMode('system')
    expect(theme.isDark.value).toBe(false)
    systemDark = true
    mediaListeners.forEach((fn) => fn())
    expect(theme.isDark.value).toBe(true)
    expect(document.documentElement.classList.contains('dark')).toBe(true)
  })

  it('ignores system changes when a fixed mode is chosen', async () => {
    const theme = await freshTheme()
    theme.setMode('light')
    systemDark = true
    mediaListeners.forEach((fn) => fn())
    expect(theme.isDark.value).toBe(false)
  })
})
