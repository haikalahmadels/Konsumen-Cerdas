import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/evaluation', () => ({
  getProgress: vi.fn(),
  startTest: vi.fn(),
  submitTest: vi.fn(),
  getResults: vi.fn(),
  submitSus: vi.fn(),
}))

import * as api from '@/api/evaluation'
import TesView from '@/views/tes/TesView.vue'
import HasilTesView from '@/views/tes/HasilTesView.vue'

const served = {
  attempt_id: 41,
  type: 'pre',
  total_questions: 2,
  questions: [
    { id: 7, competency: 'toko_berisiko', case_content: 'Kasus tujuh', question_text: 'Soal tujuh?', options: [{ id: 27, option_text: 'Satu' }, { id: 25, option_text: 'Dua' }, { id: 28, option_text: 'Tiga' }, { id: 26, option_text: 'Empat' }] },
    { id: 3, competency: 'ulasan_palsu', case_content: 'Kasus tiga', question_text: 'Soal tiga?', options: [{ id: 11, option_text: 'A1' }, { id: 12, option_text: 'A2' }, { id: 13, option_text: 'A3' }, { id: 14, option_text: 'A4' }] },
  ],
}

async function mountAt(path) {
  const router = createRouter({
    history: createWebHistory(),
    routes: [
      { path: '/tes/:type', component: TesView },
      { path: '/tes/hasil', component: HasilTesView },
      { path: '/:p(.*)*', component: { render: () => null } },
    ],
  })
  const pinia = createPinia()
  setActivePinia(pinia)
  router.replace(path)
  await router.isReady()
  const wrapper = mount(RouterView, { global: { plugins: [router, pinia], stubs: { RouterLink: RouterLinkStub } }, attachTo: document.body })
  await flushPromises()
  return { wrapper, router }
}

const button = (w, text) => w.findAll('button').find((b) => b.text().includes(text))
const settle = async () => {
  await new Promise((r) => setTimeout(r, 30))
  await flushPromises()
}

beforeEach(() => {
  window.history.replaceState(null, '', '/')
  sessionStorage.clear()
  window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} })
  vi.resetAllMocks()
  api.getProgress.mockResolvedValue({ pretest_done: false })
})

describe('TesView', () => {
  it('shows Kiko on the intro, none while answering, and A–D labels in served order', async () => {
    api.startTest.mockResolvedValue(served)
    const { wrapper } = await mountAt('/tes/pre')
    expect(wrapper.find('svg[data-mood="ready"]').exists()).toBe(true)
    await button(wrapper, 'Mulai').trigger('click')
    await settle()
    expect(wrapper.find('svg[data-mood]').exists()).toBe(false)
    expect(wrapper.text()).toContain('Kasus tujuh')
    expect(wrapper.findAll('[role="radio"]').map((r) => r.text())).toEqual(['A. Satu', 'B. Dua', 'C. Tiga', 'D. Empat'])
    wrapper.unmount()
  })

  it('submits every served answer once all are answered', async () => {
    api.startTest.mockResolvedValue(served)
    api.submitTest.mockResolvedValue({ score: 50 })
    const { wrapper, router } = await mountAt('/tes/pre')
    await button(wrapper, 'Mulai').trigger('click')
    await settle()
    await wrapper.findAll('[role="radio"]')[1].trigger('click')
    await button(wrapper, 'Berikutnya').trigger('click')
    await settle()

    expect(button(wrapper, 'Kumpulkan jawaban').attributes('disabled')).toBeDefined()
    expect(wrapper.text()).toContain('Belum dijawab: 2')

    await wrapper.findAll('[role="radio"]')[2].trigger('click')
    await button(wrapper, 'Kumpulkan jawaban').trigger('click')
    await settle()
    expect(api.submitTest).toHaveBeenCalledWith(41, [
      { question_id: 7, question_option_id: 25 },
      { question_id: 3, question_option_id: 13 },
    ])
    expect(router.currentRoute.value.path).toBe('/tes/hasil')
    expect(sessionStorage.getItem('kc-test-41')).toBeNull()
    wrapper.unmount()
  })

  it('restores answers after a refresh', async () => {
    sessionStorage.setItem('kc-test-41', JSON.stringify({ 7: 28 }))
    api.startTest.mockResolvedValue(served)
    const { wrapper } = await mountAt('/tes/pre?soal=0')
    await button(wrapper, 'Mulai').trigger('click')
    await settle()
    expect(wrapper.find('[role="radio"][aria-checked="true"]').text()).toBe('C. Tiga')
    wrapper.unmount()
  })

  it('goes to the results when the test was already submitted', async () => {
    api.startTest.mockRejectedValue({ status: 409, code: 'TEST_ALREADY_SUBMITTED', message: 'x', errors: {} })
    api.getResults.mockResolvedValue({ pre: { score: 50 }, post: null, n_gain: null, n_gain_category: null, review: [] })
    const { wrapper, router } = await mountAt('/tes/pre')
    await button(wrapper, 'Mulai').trigger('click')
    await settle()
    expect(router.currentRoute.value.path).toBe('/tes/hasil')
    wrapper.unmount()
  })
})

describe('HasilTesView', () => {
  it('shows the gain as text with its category and a proud Kiko', async () => {
    api.getResults.mockResolvedValue({ pre: { score: 50 }, post: { score: 77.78 }, n_gain: 0.5556, n_gain_category: 'sedang', review: [] })
    api.getProgress.mockResolvedValue({ sus_done: false })
    const { wrapper } = await mountAt('/tes/hasil')
    expect(wrapper.text()).toContain('0,56 (sedang)')
    expect(wrapper.find('svg[data-mood="proud"]').exists()).toBe(true)
    wrapper.unmount()
  })

  it('explains a missing gain when the pre-test was 100', async () => {
    api.getResults.mockResolvedValue({ pre: { score: 100 }, post: { score: 100 }, n_gain: null, n_gain_category: null, review: [] })
    api.getProgress.mockResolvedValue({ sus_done: true })
    const { wrapper } = await mountAt('/tes/hasil')
    expect(wrapper.text()).toContain('N-gain tidak dihitung karena skor pre-test sudah 100.')
    expect(wrapper.find('svg[data-mood="encourage"]').exists()).toBe(true)
    wrapper.unmount()
  })
})
