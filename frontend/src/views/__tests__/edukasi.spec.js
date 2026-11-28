import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/modules', () => ({ getModules: vi.fn(), getModule: vi.fn(), completeModule: vi.fn() }))

import * as api from '@/api/modules'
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

describe('EdukasiView', () => {
  it('shows one card per module and the signed-in progress', async () => {
    const { wrapper } = await mountAt('/edukasi', true)
    expect(wrapper.findAll('h3').map((h) => h.text())).toEqual(['Modul 1', 'Modul 2', 'Modul 3'])
    expect(wrapper.text()).toContain('Selesai 2 dari 3 modul')
    wrapper.unmount()
  })

  it('filters by the category in the URL', async () => {
    const { wrapper } = await mountAt('/edukasi?kategori=ulasan_palsu')
    expect(api.getModules).toHaveBeenLastCalledWith({ category: 'ulasan_palsu' })
    expect(wrapper.findAll('h3').map((h) => h.text())).toEqual(['Modul 2'])
    wrapper.unmount()
  })

  it('moves the category filter with arrow keys', async () => {
    const { wrapper, router } = await mountAt('/edukasi')
    const chips = wrapper.findAll('[role="radiogroup"] [role="radio"]')
    expect(chips[0].text()).toBe('Semua')
    await chips[0].trigger('keydown', { key: 'ArrowRight' })
    await flushPromises()
    expect(router.currentRoute.value.query.kategori).toBe('hak_konsumen')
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
