import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createRouter, createWebHistory } from 'vue-router'

vi.mock('@/api/riskScorer', () => ({
  getPlatforms: vi.fn(),
  getCategories: vi.fn(),
  getIndicators: vi.fn(),
  createAssessment: vi.fn(),
}))

import * as api from '@/api/riskScorer'
import CekTokoView from '@/views/cek-toko/CekTokoView.vue'
import { useCekTokoDraft } from '@/composables/useCekTokoDraft'

const { draft, reset } = useCekTokoDraft()

const indicators = [1, 2, 3, 4, 5, 6].map((n) => ({
  id: n,
  code: `I${n}`,
  question: `Pertanyaan ${n}?`,
  description: `Petunjuk ${n}`,
  options: [
    { id: n * 10, label: `Aman ${n}` },
    { id: n * 10 + 1, label: `Bahaya ${n}` },
  ],
}))

async function mountAt(query) {
  const router = createRouter({
    history: createWebHistory(), // real History API (jsdom) so history.state.back is tracked like in a browser
    routes: [
      { path: '/cek-toko', component: CekTokoView },
      { path: '/cek-toko/hasil/:uuid', component: { render: () => null } },
    ],
  })
  router.replace({ path: '/cek-toko', query })
  await router.isReady()
  const wrapper = mount({ template: '<RouterView />' }, { global: { plugins: [router, createPinia()] }, attachTo: document.body })
  await flushPromises()
  return { wrapper, router }
}

beforeEach(() => {
  window.history.replaceState(null, '', '/')
  vi.resetAllMocks()
  reset()
  window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} })
  api.getPlatforms.mockResolvedValue([{ id: 1, name: 'Marketplace' }])
  api.getCategories.mockResolvedValue([{ id: 1, name: 'Fashion' }])
  api.getIndicators.mockResolvedValue(indicators)
})

// jsdom fires popstate for history.back()/forward() on a later task
const settle = async () => {
  await new Promise((r) => setTimeout(r, 30))
  await flushPromises()
}

const nextButton = (w) => w.findAll('button').find((b) => b.text() === 'Berikutnya')

describe('CekTokoView', () => {
  it('shows the indicator for the step in the URL', async () => {
    const { wrapper } = await mountAt({ langkah: 3 })
    expect(wrapper.find('h1').text()).toBe('Pertanyaan 3?')
    expect(wrapper.text()).toContain('Langkah 4 dari 7')
  })

  it('falls back to the first step for an out-of-range step', async () => {
    const { wrapper } = await mountAt({ langkah: 99 })
    expect(wrapper.find('h1').text()).toBe('Tentang toko')
  })

  it('enables Berikutnya only after an answer and pushes the next step', async () => {
    const { wrapper, router } = await mountAt({ langkah: 3 })
    expect(nextButton(wrapper).attributes('disabled')).toBeDefined()
    await wrapper.findAll('[role="radio"]')[1].trigger('click')
    expect(nextButton(wrapper).attributes('disabled')).toBeUndefined()
    await nextButton(wrapper).trigger('click')
    await flushPromises()
    expect(router.currentRoute.value.query.langkah).toBe('4')
    wrapper.unmount()
  })

  it('"Sebelumnya" steps back through history instead of adding an entry', async () => {
    const { wrapper, router } = await mountAt({ langkah: 1 })
    await router.push({ path: '/cek-toko', query: { langkah: 2 } })
    await flushPromises()

    await wrapper.findAll('button').find((b) => b.text() === 'Sebelumnya').trigger('click')
    await settle()
    expect(router.currentRoute.value.query.langkah).toBe('1')

    router.forward() // a real step back leaves step 2 ahead in history
    await settle()
    expect(router.currentRoute.value.query.langkah).toBe('2')
    wrapper.unmount()
  })

  it('"Sebelumnya" on a deep-linked step replaces instead of pushing', async () => {
    const { wrapper, router } = await mountAt({ langkah: 3 })
    await wrapper.findAll('button').find((b) => b.text() === 'Sebelumnya').trigger('click')
    await flushPromises()
    expect(router.currentRoute.value.query.langkah).toBe('2')
    expect(router.options.history.state.back).toBeNull()
    wrapper.unmount()
  })

  it('submits all answers on the last step and opens the result', async () => {
    draft.value = { platform_id: 1, product_category_id: 1, store_name: 'Toko A', answers: { 1: 10, 2: 20, 3: 30, 4: 41, 5: 50, 6: 61 } }
    api.createAssessment.mockResolvedValue({ uuid: 'abc-123' })
    const { wrapper, router } = await mountAt({ langkah: 6 })

    await wrapper.findAll('button').find((b) => b.text() === 'Lihat hasil').trigger('click')
    await flushPromises()

    expect(api.createAssessment).toHaveBeenCalledWith({
      platform_id: 1,
      product_category_id: 1,
      store_name: 'Toko A',
      answers: [1, 2, 3, 4, 5, 6].map((id) => ({ risk_indicator_id: id, indicator_option_id: { 1: 10, 2: 20, 3: 30, 4: 41, 5: 50, 6: 61 }[id] })),
    })
    expect(router.currentRoute.value.path).toBe('/cek-toko/hasil/abc-123')
    expect(sessionStorage.getItem('kc-cek-toko')).toBeNull()
    wrapper.unmount()
  })

  it('shows a maintenance state when weights are invalid', async () => {
    draft.value = { platform_id: 1, product_category_id: 1, store_name: '', answers: { 1: 10, 2: 20, 3: 30, 4: 40, 5: 50, 6: 60 } }
    api.createAssessment.mockRejectedValue({ status: 422, code: 'WEIGHTS_SUM_INVALID', message: 'x', errors: {} })
    const { wrapper } = await mountAt({ langkah: 6 })
    await wrapper.findAll('button').find((b) => b.text() === 'Lihat hasil').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Penilaian sedang dalam perbaikan.')
    wrapper.unmount()
  })
})
