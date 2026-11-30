import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('@/api/auth', () => ({ logout: vi.fn().mockResolvedValue(null) }))

import { logout } from '@/api/auth'
import AdminLayout from '@/layouts/AdminLayout.vue'
import { useAuthStore } from '@/stores/auth'

describe('AdminLayout', () => {
  it('lets the admin go back to the site and sign out from the sidebar', async () => {
    const Blank = { render: () => null }
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: Blank }, { path: '/admin', component: Blank }] })
    router.push('/admin')
    await router.isReady()
    const pinia = createPinia()
    setActivePinia(pinia)
    useAuthStore().user = { id: 1, name: 'Admin', role: 'admin' }
    const w = mount(AdminLayout, { props: { links: [{ to: '/admin', label: 'Dashboard' }] }, global: { plugins: [router, pinia] } })

    expect(w.find('#admin-nav [data-action="site"]').attributes('href')).toBe('/')
    expect(w.find('#admin-nav [data-action="site"]').text()).toContain('Lihat situs')
    const out = w.find('#admin-nav [data-action="logout"]')
    expect(out.text()).toContain('Keluar')
    await out.trigger('click')
    await flushPromises()
    expect(logout).toHaveBeenCalled()
    expect(useAuthStore().isAuthenticated).toBe(false)
    expect(router.currentRoute.value.path).toBe('/')
  })
})
