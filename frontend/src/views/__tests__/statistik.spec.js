import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/stats', () => ({ getStats: vi.fn() }))
// jsdom has no canvas: a stub that exposes the chart data as props
vi.mock('vue-chartjs', () => {
  const stub = (name) => defineComponent({ name, props: ['data', 'options'], render: () => h('canvas') })
  return { Line: stub('Line'), Bar: stub('Bar') }
})

import { getStats } from '@/api/stats'
import StatistikView from '@/views/StatistikView.vue'

const stats = (over = {}) => ({
  period: { from: '2026-05-29', to: '2026-11-29', real_only: false },
  summary: { total_assessments: 184, approved_reports: 0, high_risk_percentage: 32.6 },
  risk_distribution: [
    { risk_level: 'rendah', count: 71 },
    { risk_level: 'sedang', count: 53 },
    { risk_level: 'tinggi', count: 60 },
  ],
  monthly_trend: [
    { month: '2026-10', assessments: 30, reports: 0 },
    { month: '2026-11', assessments: 41, reports: 0 },
  ],
  top_fraud_modes: [],
  risky_categories: [{ product_category: 'Elektronik & gadget', avg_score: 54.2, assessments: 48 }],
  top_indicators: [{ code: 'I4', name: 'Metode pembayaran', high_value_count: 77 }],
  contains_seed_data: true,
  ...over,
})

async function mountAt(path) {
  const router = createRouter({ history: createWebHistory(), routes: [{ path: '/statistik', component: StatistikView }] })
  router.push(path)
  await router.isReady()
  const w = mount(defineComponent({ render: () => h(RouterView) }), { global: { plugins: [router] } })
  await flushPromises()
  return { w, router }
}

describe('StatistikView', () => {
  beforeEach(() => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-11-29T10:00:00+07:00'))
    getStats.mockReset()
  })
  afterEach(() => vi.useRealTimers())

  it('shows the summary, the seed badge and the risk table', async () => {
    getStats.mockResolvedValue(stats())
    const { w } = await mountAt('/statistik')
    expect(getStats).toHaveBeenCalledWith({ from: '2026-05-29', to: '2026-11-29', real_only: false })
    expect(w.text()).toContain('Total penilaian')
    expect(w.find('.sr-only').text()).toContain('184')
    expect(w.text()).toContain('Sebagian data adalah data contoh')

    const risk = w.findAll('section').find((s) => s.find('h2').text() === 'Distribusi tingkat risiko')
    expect(risk.findAll('[data-bar]').map((b) => b.attributes('style'))).toEqual([
      expect.stringContaining('var(--risk-low)'),
      expect.stringContaining('var(--risk-mid)'),
      expect.stringContaining('var(--risk-high)'),
    ])
    await risk.find('button').trigger('click')
    expect(risk.findAll('tbody tr').map((r) => r.text())).toEqual(['Rendah71 (38,6%)', 'Sedang53 (28,8%)', 'Tinggi60 (32,6%)'])
  })

  it('hides the seed badge and the fraud panel when not applicable, one trend line without reports', async () => {
    getStats.mockResolvedValue(stats({ contains_seed_data: false }))
    const { w } = await mountAt('/statistik')
    expect(w.text()).not.toContain('Sebagian data adalah data contoh')
    expect(w.text()).not.toContain('Modus penipuan')
    const line = w.findComponent({ name: 'Line' })
    expect(line.props('data').datasets).toHaveLength(1)
    expect(line.props('data').labels).toEqual(['Okt 2026', 'Nov 2026'])
  })

  it('puts filter changes in the URL and refetches', async () => {
    getStats.mockResolvedValue(stats())
    const { w, router } = await mountAt('/statistik')
    await w.findAll('[role="radio"]').find((c) => c.text() === '12 bulan').trigger('click')
    await flushPromises()
    expect(router.currentRoute.value.query).toEqual({ dari: '2025-11-29', sampai: '2026-11-29' })
    expect(getStats).toHaveBeenLastCalledWith({ from: '2025-11-29', to: '2026-11-29', real_only: false })
  })

  it('reads the filter from the URL', async () => {
    getStats.mockResolvedValue(stats())
    await mountAt('/statistik?dari=2026-01-01&sampai=2026-03-31&asli=1')
    expect(getStats).toHaveBeenCalledWith({ from: '2026-01-01', to: '2026-03-31', real_only: true })
  })
})
