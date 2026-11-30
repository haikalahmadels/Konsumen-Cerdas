import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/modules', () => ({ getModules: vi.fn(), getModule: vi.fn(), completeModule: vi.fn() }))
vi.mock('@/api/evaluation', () => ({ getProgress: vi.fn() }))

import * as api from '@/api/modules'
import { getProgress } from '@/api/evaluation'
import { useAuthStore } from '@/stores/auth'
import EdukasiView from '@/views/edukasi/EdukasiView.vue'
import ModulView from '@/views/edukasi/ModulView.vue'

const mod = (n, category, done = null) => ({
  id: n,
  slug: `modul-${n}`,
  title: `Modul ${n}`,
  category,
  summary: `Ringkasan ${n}`,
  reading_minutes: 4,
  is_completed: done,
})

async function mountAt(path, signedIn = false) {
  const router = createRouter({
    history: createWebHistory(),
    routes: [
      { path: '/edukasi', component: EdukasiView },
      { path: '/edukasi/:slug', component: ModulView },
      { path: '/masuk', component: { render: () => null } },
    ],
  })
  const pinia = createPinia()
  setActivePinia(pinia)
  if (signedIn) useAuthStore().user = { id: 1, name: 'Rina', role: 'user' }
  router.replace(path)
  await router.isReady()
  const wrapper = mount(RouterView, { global: { plugins: [router, pinia] }, attachTo: document.body })
  await flushPromises()
  return { wrapper, router }
}

const all = [mod(1, 'hak_konsumen', false), mod(2, 'ulasan_palsu', true), mod(3, 'toko_berisiko', true)]

beforeEach(() => {
  window.history.replaceState(null, '', '/')
  window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} })
  window.IntersectionObserver = class {
    observe() {}
    unobserve() {}
    disconnect() {}
  }
  vi.resetAllMocks()
  api.getModules.mockImplementation(async (params) => (params?.category ? all.filter((m) => m.category === params.category) : all))
})

const rail = (w, title) => w.findAll('[data-rail]').find((r) => r.find('h2').text() === title)
const railTitles = (w, title) => rail(w, title)?.findAll('[data-episode] h3').map((h) => h.text())

describe('EdukasiView', () => {
  it('features the first unfinished module in the hero and shows progress', async () => {
    getProgress.mockResolvedValue({ pretest_done: true })
    const { wrapper } = await mountAt('/edukasi', true)
    expect(wrapper.find('[data-hero] h1').text()).toBe('Modul 1')
    expect(wrapper.find('[data-hero] a[href="/edukasi/modul-1"]').exists()).toBe(true)
    expect(wrapper.text()).toContain('Selesai 2 dari 3 modul')
    wrapper.unmount()
  })

  it('lists unfinished modules under "Lanjutkan belajar" for participants who started', async () => {
    getProgress.mockResolvedValue({ pretest_done: true })
    const { wrapper } = await mountAt('/edukasi', true)
    expect(railTitles(wrapper, 'Lanjutkan belajar')).toEqual(['Modul 1'])
    wrapper.unmount()
  })

  it('has no "Lanjutkan belajar" rail for guests', async () => {
    const { wrapper } = await mountAt('/edukasi')
    expect(rail(wrapper, 'Lanjutkan belajar')).toBeUndefined()
    expect(wrapper.find('[data-hero] h1').text()).toBe('Modul 1')
    wrapper.unmount()
  })

  it('gives each category its own rail', async () => {
    const { wrapper } = await mountAt('/edukasi')
    expect(railTitles(wrapper, 'Hak Konsumen')).toEqual(['Modul 1'])
    expect(railTitles(wrapper, 'Ulasan Palsu')).toEqual(['Modul 2'])
    expect(railTitles(wrapper, 'Toko Berisiko')).toEqual(['Modul 3'])
    expect(rail(wrapper, 'Cara Komplain')).toBeUndefined() // empty categories are skipped
    expect(rail(wrapper, 'Alat untukmu').find('a[href="/cek-toko"]').exists()).toBe(true)
    wrapper.unmount()
  })

  it('locks modules until the pre-test is done', async () => {
    getProgress.mockResolvedValue({ pretest_done: false })
    const { wrapper } = await mountAt('/edukasi', true)
    expect(wrapper.text()).toContain('Kerjakan pre-test dulu')
    expect(wrapper.findAll('a[href="/tes/pre"]')).toHaveLength(1) // one call to action, not two
    expect(rail(wrapper, 'Hak Konsumen').find('[data-episode] a').exists()).toBe(false)
    expect(rail(wrapper, 'Lanjutkan belajar')).toBeUndefined()
    wrapper.unmount()
  })

  it('shows summaries without hover on touch screens', async () => {
    window.matchMedia = () => ({ matches: false, addEventListener() {}, removeEventListener() {} })
    const { wrapper } = await mountAt('/edukasi')
    expect(wrapper.find('[data-episode]').classes()).toContain('is-touch')
    wrapper.unmount()
  })

  it('shows rail buttons only when the row is wider than the screen, and scrolls with next', async () => {
    const { wrapper } = await mountAt('/edukasi')
    const list = rail(wrapper, 'Alat untukmu').find('ul').element
    expect(rail(wrapper, 'Alat untukmu').find('[data-next]').exists()).toBe(false) // everything fits: nothing to scroll
    list.scrollBy = vi.fn()
    Object.defineProperty(list, 'clientWidth', { value: 600 })
    Object.defineProperty(list, 'scrollWidth', { value: 1400 })
    window.dispatchEvent(new Event('resize'))
    await flushPromises()
    await rail(wrapper, 'Alat untukmu').find('[data-next]').trigger('click')
    expect(list.scrollBy).toHaveBeenCalledWith({ left: 540, behavior: 'smooth' })
    wrapper.unmount()
  })
})

describe('ModulView', () => {
  const detail = { ...mod(4, 'toko_berisiko', false), content: '## Poin kunci\n\n<script>alert(1)</script>\n\n- Satu' }

  it('renders sanitised content and asks guests to sign in', async () => {
    api.getModule.mockResolvedValue({ ...detail, is_completed: null })
    const { wrapper } = await mountAt('/edukasi/modul-4')
    expect(wrapper.find('.prose-kc h2').text()).toBe('Poin kunci')
    expect(wrapper.find('.prose-kc script').exists()).toBe(false)
    const login = wrapper.findAll('a').find((a) => a.text() === 'Masuk untuk menyimpan progres')
    expect(login.attributes('href')).toBe('/masuk?redirect=/edukasi/modul-4')
    wrapper.unmount()
  })

  it('marks the module done once for a signed-in user', async () => {
    api.getModule.mockResolvedValue(detail)
    api.completeModule.mockResolvedValue({ slug: 'modul-4', completed_at: '2026-11-29T10:00:00+07:00', modules_completed: 3 })
    const { wrapper } = await mountAt('/edukasi/modul-4', true)
    const button = () => wrapper.findAll('button').find((b) => /Tandai selesai|Sudah selesai/.test(b.text()))
    await button().trigger('click')
    await flushPromises()
    await button().trigger('click')
    await flushPromises()
    expect(api.completeModule).toHaveBeenCalledTimes(1)
    expect(button().text()).toContain('Sudah selesai')
    wrapper.unmount()
  })

  it('starts in the done state for a completed module', async () => {
    api.getModule.mockResolvedValue({ ...detail, is_completed: true })
    const { wrapper } = await mountAt('/edukasi/modul-4', true)
    expect(wrapper.text()).toContain('Sudah selesai')
    wrapper.unmount()
  })

  it('shows the pre-test lock for signed-in users who have not taken it', async () => {
    api.getModule.mockRejectedValue({ status: 403, code: 'PRETEST_REQUIRED', message: 'Selesaikan pre-test terlebih dahulu.', errors: {} })
    const { wrapper } = await mountAt('/edukasi/modul-4', true)
    expect(wrapper.text()).toContain('Kerjakan pre-test dulu, ya.')
    expect(wrapper.find('svg[data-mood="ready"]').exists()).toBe(true)
    wrapper.unmount()
  })

  it('shows a not-found state', async () => {
    api.getModule.mockRejectedValue({ status: 404, message: 'x', errors: {} })
    const { wrapper } = await mountAt('/edukasi/tidak-ada')
    expect(wrapper.text()).toContain('Materi tidak ditemukan.')
    wrapper.unmount()
  })
})
