import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { createPinia, setActivePinia } from 'pinia'
import { useAuthStore } from '@/stores/auth'
import BottomNav from '@/components/BottomNav.vue'
import AppHeader from '@/components/AppHeader.vue'

window.matchMedia = vi.fn().mockReturnValue({ matches: false, addEventListener() {}, removeEventListener() {} })

const Blank = { render: () => null }
function makeRouter() {
  return createRouter({
    history: createMemoryHistory(),
    routes: ['/', '/cek-toko', '/edukasi', '/simulasi', '/masuk', '/akun', '/surat-komplain', '/statistik'].map((path) => ({ path, component: Blank })),
  })
}

async function mountWith(Comp, path = '/') {
  const router = makeRouter()
  router.push(path)
  await router.isReady()
  return mount(Comp, { global: { plugins: [router, pinia] } })
}

let pinia
beforeEach(() => {
  pinia = createPinia()
  setActivePinia(pinia)
})

describe('BottomNav', () => {
  it('shows 5 items ending with "Masuk" for guests', async () => {
    const w = await mountWith(BottomNav)
    const items = w.findAll('a')
    expect(items).toHaveLength(5)
    expect(items.at(-1).text()).toBe('Masuk')
  })

  it('ends with "Profil" for signed-in users', async () => {
    useAuthStore().user = { id: 1, name: 'Rina', role: 'user' }
    const w = await mountWith(BottomNav)
    expect(w.findAll('a').at(-1).text()).toBe('Profil')
  })

  it('marks the active route with aria-current="page"', async () => {
    const w = await mountWith(BottomNav, '/edukasi')
    const current = w.findAll('a').filter((a) => a.attributes('aria-current') === 'page')
    expect(current).toHaveLength(1)
    expect(current[0].text()).toBe('Edukasi')
  })
})

describe('AppHeader', () => {
  it('places the active pill without sliding when coming from a page outside the menu', async () => {
    const w = await mountWith(AppHeader, '/akun')
    expect(w.find('[data-nav-pill]').exists()).toBe(false)
    await w.vm.$router.push('/statistik')
    await flushPromises()
    expect(w.find('[data-nav-pill]').classes()).not.toContain('transition-[left,width]')
    await w.vm.$router.push('/edukasi')
    await flushPromises()
    expect(w.find('[data-nav-pill]').classes()).toContain('transition-[left,width]')
  })

  it('shows the signed-in user by first name and initial, linking to the profile', async () => {
    useAuthStore().user = { id: 1, name: 'rina maharani', role: 'user' }
    const w = await mountWith(AppHeader)
    const profile = w.find('a[href="/akun"]')
    expect(profile.text()).toBe('Rrina')
    expect(profile.attributes('aria-label')).toBe('Profil rina maharani')
    expect(w.find('a[href="/masuk"]').exists()).toBe(false)
  })

  it('becomes compact after scrolling past 16px', async () => {
    const w = await mountWith(AppHeader)
    expect(w.find('header').classes()).not.toContain('is-compact')
    window.scrollY = 20
    window.dispatchEvent(new Event('scroll'))
    await w.vm.$nextTick()
    expect(w.find('header').classes()).toContain('is-compact')
  })
})
