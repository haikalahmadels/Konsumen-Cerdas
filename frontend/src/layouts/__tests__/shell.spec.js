import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'
import AppHeader from '@/components/AppHeader.vue'

window.matchMedia = vi.fn().mockReturnValue({ matches: false, addEventListener() {}, removeEventListener() {} })
const Page = { template: '<p>halaman</p>' }

async function mountAt(path) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      {
        path: '/',
        component: PublicLayout,
        children: [
          { path: 'edukasi', component: Page },
          { path: 'cek-toko', component: Page },
          { path: 'statistik', component: Page, meta: { progress: true } },
          { path: 'tes/:type', component: Page, meta: { calm: true } },
        ],
      },
    ],
  })
  router.push(path)
  await router.isReady()
  const w = mount({ template: '<RouterView />' }, { global: { plugins: [router, createPinia()] } })
  await flushPromises()
  return w
}

beforeEach(() => setActivePinia(createPinia()))

describe('PublicLayout shell', () => {
  it('draws the ambient backdrop and a page transition on normal pages', async () => {
    const w = await mountAt('/edukasi')
    expect(w.find('[data-ambient]').exists()).toBe(true)
    expect(w.find('main').attributes('data-calm')).toBeUndefined()
    expect(w.text()).toContain('halaman')
  })

  it('keeps test pages calm: no backdrop, no transition', async () => {
    const w = await mountAt('/tes/pre')
    expect(w.find('[data-ambient]').exists()).toBe(false)
    expect(w.find('main').attributes('data-calm')).toBe('true')
    expect(w.text()).toContain('halaman')
  })

  it('shows the scroll progress bar only where the route asks for it', async () => {
    expect((await mountAt('/statistik')).find('[data-scroll-progress]').exists()).toBe(true)
    expect((await mountAt('/cek-toko')).find('[data-scroll-progress]').exists()).toBe(false)
  })
})

describe('AppHeader pill', () => {
  it('places the sliding pill on the active link', async () => {
    const router = createRouter({ history: createMemoryHistory(), routes: ['/', '/edukasi', '/cek-toko', '/simulasi', '/surat-komplain', '/statistik'].map((path) => ({ path, component: Page })) })
    router.push('/edukasi')
    await router.isReady()
    const w = mount(AppHeader, { global: { plugins: [router, createPinia()] } })
    await flushPromises()
    expect(w.find('[data-nav-pill]').attributes('data-for')).toBe('/edukasi')
    await router.push('/statistik')
    await flushPromises()
    expect(w.find('[data-nav-pill]').attributes('data-for')).toBe('/statistik')
  })
})
