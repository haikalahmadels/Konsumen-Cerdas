import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/stats', () => ({ getAdminStats: vi.fn() }))
vi.mock('vue-chartjs', () => ({ Bar: defineComponent({ name: 'Bar', props: ['data', 'options'], render: () => h('canvas') }) }))

import { getAdminStats } from '@/api/stats'
import { chartTheme } from '@/design/chartTheme'
import DashboardAdminView from '@/views/admin/DashboardAdminView.vue'

const comp = (competency, avg_pre, avg_post) => ({ competency, avg_pre, avg_post })
const fixture = (over = {}) => ({
  evaluation: {
    participants: { registered: 40, pretest_done: 35, posttest_done: 28, sus_done: 25 },
    avg_pretest: 52.4,
    avg_posttest: 78.1,
    avg_n_gain: 0.4612,
    n_gain_distribution: [{ category: 'tinggi', count: 6 }, { category: 'sedang', count: 17 }, { category: 'rendah', count: 5 }],
    by_competency: [comp('toko_berisiko', 48.2, 80.5), comp('ulasan_palsu', 55, 79.3), comp('hak_konsumen', 50, 74), comp('langkah_komplain', 56.1, 78.8)],
    avg_sus: 76.3,
  },
  simulation: null,
  moderation: null,
  ...over,
})

async function mountView() {
  const router = createRouter({ history: createWebHistory(), routes: [{ path: '/admin/dashboard', component: DashboardAdminView }] })
  router.push('/admin/dashboard')
  await router.isReady()
  const w = mount(defineComponent({ render: () => h(RouterView) }), { global: { plugins: [router] } })
  await flushPromises()
  return w
}

describe('DashboardAdminView', () => {
  it('shows the participant funnel, gain and SUS with their categories', async () => {
    getAdminStats.mockResolvedValue(fixture())
    const w = await mountView()
    for (const label of ['Terdaftar', 'Pre-test', 'Post-test', 'SUS']) expect(w.text()).toContain(label)
    expect(w.text()).toContain('0,46 · sedang')
    expect(w.text()).toContain('76,3 · di atas rata-rata (68)')
  })

  it('draws pre vs post per competency in the two series colours, with a table', async () => {
    getAdminStats.mockResolvedValue(fixture())
    const w = await mountView()
    const bar = w.findComponent({ name: 'Bar' })
    expect(bar.props('data').datasets.map((d) => d.label)).toEqual(['Pre-test', 'Post-test'])
    expect(bar.props('data').datasets.map((d) => d.backgroundColor)).toEqual(chartTheme(document.documentElement.classList.contains('dark')).series)
    const panel = w.findAll('section').find((s) => s.find('h2').text() === 'Rata-rata pre-test vs post-test')
    await panel.find('button').trigger('click')
    expect(panel.findAll('tbody tr')[0].text()).toBe('Toko berisiko48,280,5')
  })

  it('omits empty averages and later-feature panels', async () => {
    getAdminStats.mockResolvedValue(fixture({ evaluation: { ...fixture().evaluation, avg_n_gain: null, avg_sus: null } }))
    const w = await mountView()
    expect(w.text()).toContain('Belum ada data')
    expect(w.text()).not.toContain('Simulasi')
    expect(w.text()).not.toContain('Moderasi')
  })
})

describe('DashboardAdminView simulation panel', () => {
  it('shows sessions, accuracy and the most-missed red flags', async () => {
    getAdminStats.mockResolvedValue(fixture({
      simulation: { sessions_finished: 12, avg_accuracy: 68.4, most_missed_red_flags: [{ tag: 'waktu_berdekatan', label: 'Banyak ulasan di waktu berdekatan', missed: 9 }] },
    }))
    const w = await mountView()
    const panel = w.findAll('section').find((s) => s.find('h2').text() === 'Simulasi ulasan')
    expect(panel.text()).toContain('12 sesi selesai · akurasi rata-rata 68,4%')
    expect(panel.text()).toContain('Banyak ulasan di waktu berdekatan')
    expect(panel.text()).toContain('9 kali')
  })
})

describe('DashboardAdminView moderation', () => {
  it('links to the moderation queue with the pending count', async () => {
    getAdminStats.mockResolvedValue(fixture({ moderation: { pending_reports: 4 } }))
    const w = await mountView()
    const link = w.find('a[href="/admin/laporan"]')
    expect(link.exists()).toBe(true)
    expect(link.text()).toContain('4 laporan menunggu')
  })
})
