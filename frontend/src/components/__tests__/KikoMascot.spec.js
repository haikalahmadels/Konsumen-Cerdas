import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

const MOODS = ['greet', 'happy', 'thinking', 'caution', 'ready', 'proud', 'encourage', 'confused']

function setReducedMotion(on) {
  window.matchMedia = () => ({ matches: on, addEventListener() {}, removeEventListener() {} })
}

async function load() {
  vi.resetModules()
  return (await import('@/components/KikoMascot.vue')).default
}

beforeEach(() => vi.useFakeTimers())
afterEach(() => vi.useRealTimers())

describe('KikoMascot', () => {
  it.each(MOODS)('renders mood %s as a decorative svg', async (mood) => {
    setReducedMotion(false)
    const Kiko = await load()
    const w = mount(Kiko, { props: { mood } })
    const svg = w.find('svg')
    expect(svg.attributes('aria-hidden')).toBe('true')
    expect(svg.attributes('data-mood')).toBe(mood)
  })

  it('stops idle motion after 10 seconds', async () => {
    setReducedMotion(false)
    const Kiko = await load()
    const w = mount(Kiko, { props: { mood: 'greet' } })
    expect(w.find('svg').classes()).toContain('kiko-idle')
    vi.advanceTimersByTime(10000)
    await w.vm.$nextTick()
    expect(w.find('svg').classes()).not.toContain('kiko-idle')
  })

  it('has no idle motion with reduced motion', async () => {
    setReducedMotion(true)
    const Kiko = await load()
    const w = mount(Kiko, { props: { mood: 'happy' } })
    expect(w.find('svg').classes()).not.toContain('kiko-idle')
  })
})

describe('EmptyState with mood', () => {
  it('renders Kiko when mood is given', async () => {
    setReducedMotion(false)
    vi.resetModules()
    const { default: EmptyState } = await import('@/components/EmptyState.vue')
    const w = mount(EmptyState, { props: { title: 'Ups', mood: 'confused' } })
    expect(w.find('svg[data-mood="confused"]').exists()).toBe(true)
  })
})
