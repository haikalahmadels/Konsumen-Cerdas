import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import RouteProgress from '@/components/RouteProgress.vue'

afterEach(() => vi.useRealTimers())

describe('RouteProgress', () => {
  it('shows a bar only while a navigation is slow, and hides it once the page arrives', async () => {
    vi.useFakeTimers()
    let release
    const slow = () => new Promise((r) => (release = () => r({ render: () => null })))
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: { render: () => null } }, { path: '/lambat', component: slow }] })
    router.push('/')
    await router.isReady()
    const w = mount(RouteProgress, { global: { plugins: [router] } })
    const nav = router.push('/lambat')
    await vi.advanceTimersByTimeAsync(50)
    expect(w.find('[data-route-progress]').exists()).toBe(false) // fast navigations never flash a bar
    await vi.advanceTimersByTimeAsync(200)
    expect(w.find('[data-route-progress]').exists()).toBe(true)
    release()
    await nav
    await flushPromises()
    expect(w.find('[data-route-progress]').exists()).toBe(false)
  })
})
