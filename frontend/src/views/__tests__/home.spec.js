import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('@/api/stats', () => ({ getStats: vi.fn() }))

import { getStats } from '@/api/stats'
import { useReducedMotion } from '@/composables/useReducedMotion'
import { deps } from '@/design/particleShield'
import HomeView from '@/views/HomeView.vue'
import ParticleShield from '@/components/ParticleShield.vue'

const stats = (over = {}) => ({ summary: { total_assessments: 155, approved_reports: 12, high_risk_percentage: 25.6 }, contains_seed_data: false, ...over })
const original = { ...deps }
const mounted = []

async function mountHome() {
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: HomeView }, { path: '/:p(.*)', component: { render: () => null } }] })
  router.push('/')
  await router.isReady()
  const w = mount({ template: '<RouterView />' }, { global: { plugins: [router, createPinia()] }, attachTo: document.body })
  mounted.push(w)
  await flushPromises()
  return w
}

beforeEach(() => {
  vi.resetAllMocks()
  window.matchMedia = vi.fn().mockReturnValue({ matches: false, addEventListener() {}, removeEventListener() {} })
  useReducedMotion().value = false
  getStats.mockResolvedValue(stats())
})
afterEach(() => {
  mounted.splice(0).forEach((w) => w.unmount())
  Object.assign(deps, original)
  useReducedMotion().value = false
})

describe('HomeView', () => {
  it('leads with the promise and the two main actions', async () => {
    const w = await mountHome()
    expect(w.find('h1').attributes('aria-label')).toBe('Belanja online tanpa was-was.')
    expect(w.find('a[href="/cek-toko"]').exists()).toBe(true)
    expect(w.find('a[href="/simulasi"]').exists()).toBe(true)
  })

  it('shows real numbers from /stats and labels demo data', async () => {
    let w = await mountHome()
    expect(w.text()).toContain('155')
    expect(w.text()).toContain('12')
    expect(w.text()).not.toContain('data contoh')
    getStats.mockResolvedValue(stats({ contains_seed_data: true }))
    w = await mountHome()
    expect(w.text()).toContain('data contoh')
  })

  it('keeps the page when stats fail', async () => {
    getStats.mockRejectedValue({ status: 0, message: 'offline' })
    const w = await mountHome()
    expect(w.find('[data-stats]').exists()).toBe(false)
    expect(w.find('a[href="/cek-toko"]').exists()).toBe(true)
  })

  it('lists the four tools', async () => {
    const w = await mountHome()
    for (const href of ['/cek-toko', '/simulasi', '/surat-komplain', '/edukasi']) expect(w.find(`[data-tools] a[href="${href}"]`).exists()).toBe(true)
  })
})

describe('ParticleShield', () => {
  it('shows the static shield without WebGL and never loads three', async () => {
    deps.hasWebGL = () => false
    deps.createShield = vi.fn()
    const w = mount(ParticleShield)
    await flushPromises()
    expect(w.find('[data-static-shield]').exists()).toBe(true)
    expect(deps.createShield).not.toHaveBeenCalled()
    expect(w.attributes('aria-hidden')).toBe('true')
  })

  it('shows the static shield with reduced motion even when WebGL works', async () => {
    useReducedMotion().value = true
    deps.hasWebGL = () => true
    deps.createShield = vi.fn()
    const w = mount(ParticleShield)
    await flushPromises()
    expect(w.find('[data-static-shield]').exists()).toBe(true)
    expect(deps.createShield).not.toHaveBeenCalled()
  })

  it('starts the scene, follows the page scroll without re-rendering, and disposes it on unmount', async () => {
    const scene = { setProgress: vi.fn(), setRunning: vi.fn(), dispose: vi.fn() }
    deps.hasWebGL = () => true
    deps.createShield = vi.fn().mockResolvedValue(scene)
    const w = mount(ParticleShield, { attachTo: document.body })
    await flushPromises()
    expect(deps.createShield).toHaveBeenCalledWith(w.find('canvas').element, expect.objectContaining({ count: expect.any(Number) }))
    const renders = vi.fn()
    w.vm.$.update = renders // a scroll must not schedule a Vue render
    window.innerHeight = 800
    window.scrollY = 160
    window.dispatchEvent(new Event('scroll'))
    await new Promise((r) => requestAnimationFrame(r))
    expect(scene.setProgress).toHaveBeenLastCalledWith(0.5) // 160 / (800 * 0.4)
    expect(renders).not.toHaveBeenCalled()
    window.scrollY = 2000 // hero long gone: hidden and paused
    window.dispatchEvent(new Event('scroll'))
    await new Promise((r) => requestAnimationFrame(r))
    expect(w.element.style.opacity).toBe('0')
    expect(scene.setRunning).toHaveBeenLastCalledWith(false)
    w.unmount()
    expect(scene.dispose).toHaveBeenCalled()
    window.scrollY = 0
  })

  it('falls back to the static shield when the scene fails to start', async () => {
    deps.hasWebGL = () => true
    deps.createShield = vi.fn().mockRejectedValue(new Error('context lost'))
    const w = mount(ParticleShield)
    await flushPromises()
    expect(w.find('[data-static-shield]').exists()).toBe(true)
  })
})
