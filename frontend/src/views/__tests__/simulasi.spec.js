import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/simulation', () => ({ startSimulation: vi.fn(), getSimulation: vi.fn(), answerReview: vi.fn() }))

import * as api from '@/api/simulation'
import SimulasiView from '@/views/simulasi/SimulasiView.vue'
import SesiView from '@/views/simulasi/SesiView.vue'

const card = (id) => ({ position: id, reviewer_name: 'd***a', product_name: `Produk ${id}`, rating: 5, review_text: `Ulasan nomor ${id}`, posted_label: '2 hari lalu' })
const key = (fake) => ({ is_fake: fake, red_flags: fake ? [{ tag: 'pujian_generik', label: 'Pujian umum tanpa isi' }] : [], explanation: 'Karena alasan tertentu.' })
const session = (answered = 0, over = {}) => ({
  uuid: 'abc',
  total_items: 10,
  answered_count: answered,
  correct_count: answered,
  is_finished: false,
  items: Array.from({ length: 10 }, (_, i) => ({ ...card(i + 1), result: i < answered ? { answer_is_fake: true, is_correct: true, ...key(true) } : null })),
  ...over,
})

async function mountAt(path) {
  const router = createRouter({
    history: createWebHistory(),
    routes: [
      { path: '/simulasi', component: SimulasiView },
      { path: '/simulasi/:uuid', component: SesiView },
      { path: '/:p(.*)*', component: { render: () => null } },
    ],
  })
  router.push(path)
  await router.isReady()
  const w = mount(defineComponent({ render: () => h(RouterView) }), { global: { plugins: [router] }, attachTo: document.body })
  await flushPromises()
  return { w, router }
}

beforeEach(() => {
  setActivePinia(createPinia())
  vi.resetAllMocks()
})

describe('SimulasiView', () => {
  it('starts a session and opens it, with a sign-in note for guests', async () => {
    api.startSimulation.mockResolvedValue({ uuid: 'abc', items: [] })
    const { w, router } = await mountAt('/simulasi')
    expect(w.text()).toContain('Masuk dulu supaya sesi ini tercatat untuk syarat post-test.')
    await w.findAll('button').find((b) => b.text() === 'Mulai latihan').trigger('click')
    await flushPromises()
    expect(router.currentRoute.value.path).toBe('/simulasi/abc')
  })

  it('shows the pre-test lock and the unavailable message', async () => {
    api.startSimulation.mockRejectedValueOnce({ status: 403, code: 'PRETEST_REQUIRED' })
    const { w } = await mountAt('/simulasi')
    await w.findAll('button').find((b) => b.text() === 'Mulai latihan').trigger('click')
    await flushPromises()
    expect(w.text()).toContain('Kerjakan pre-test dulu, ya.')

    api.startSimulation.mockRejectedValueOnce({ status: 503, code: 'SIMULATION_UNAVAILABLE', message: 'Bank ulasan belum cukup.' })
    const second = await mountAt('/simulasi')
    await second.w.findAll('button').find((b) => b.text() === 'Mulai latihan').trigger('click')
    await flushPromises()
    expect(second.w.text()).toContain('Bank ulasan belum cukup.')
  })
})

describe('SesiView', () => {
  it('resumes at the first unanswered review', async () => {
    api.getSimulation.mockResolvedValue(session(3))
    const { w } = await mountAt('/simulasi/abc')
    expect(w.text()).toContain('Ulasan 4 dari 10')
    expect(w.text()).toContain('Ulasan nomor 4')
    expect(w.text()).not.toContain('Ulasan nomor 5')
  })

  it('locks both buttons while grading, then shows the feedback and moves focus to next', async () => {
    api.getSimulation.mockResolvedValue(session(0))
    let resolve
    api.answerReview.mockReturnValue(new Promise((r) => (resolve = r)))
    const { w } = await mountAt('/simulasi/abc')

    await w.findAll('button').find((b) => b.text().includes('Palsu')).trigger('click')
    expect(api.answerReview).toHaveBeenCalledWith('abc', 1, true)
    const buttons = w.findAll('button').filter((b) => ['Asli', 'Palsu'].some((t) => b.text().includes(t)))
    expect(buttons.every((b) => b.attributes('disabled') !== undefined)).toBe(true)

    expect(w.find('[role="status"]').exists()).toBe(true) // present before the result, so it is announced
    resolve({ position: 1, is_correct: false, ...key(false), answered_count: 1, correct_count: 0, is_finished: false })
    await flushPromises()
    const status = w.find('[role="status"]')
    expect(status.text()).toBe('Belum tepat. Ulasan ini asli.')
    expect(w.text()).toContain('Karena alasan tertentu.')
    expect(w.find('[data-review-card]').classes()).toContain('is-wrong')
    expect(w.find('[data-review-card]').classes()).not.toContain('is-correct')
    expect(document.activeElement?.textContent).toContain('Ulasan berikutnya')

    await w.findAll('button').find((b) => b.text().includes('Ulasan berikutnya')).trigger('click')
    await flushPromises()
    expect(w.text()).toContain('Ulasan nomor 2')
    expect(document.activeElement?.textContent).toBe('Ulasan 2 dari 10')
    expect(w.find('[role="status"]').text()).toBe('')
  })

  it('shows the score, missed red flags and modules when finished', async () => {
    api.getSimulation.mockResolvedValue(session(10, {
      correct_count: 7,
      is_finished: true,
      missed_red_flags: [{ tag: 'waktu_berdekatan', label: 'Banyak ulasan di waktu berdekatan', missed: 2 }],
      recommended_modules: [{ slug: 'mengenali-ulasan-palsu', title: 'Cara Mengenali Ulasan Palsu' }],
    }))
    const { w } = await mountAt('/simulasi/abc')
    expect(w.text()).toContain('7 dari 10')
    expect(w.text()).toContain('Banyak ulasan di waktu berdekatan')
    expect(w.text()).toContain('2 kali terlewat')
    expect(w.find('a[href="/edukasi/mengenali-ulasan-palsu"]').exists()).toBe(true)
  })

  it('shows not found for an unknown session', async () => {
    api.getSimulation.mockRejectedValue({ status: 404 })
    const { w } = await mountAt('/simulasi/zzz')
    expect(w.text()).toContain('Sesi tidak ditemukan.')
  })
})
