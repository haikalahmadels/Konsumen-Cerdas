import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'

vi.mock('@/api/riskScorer', () => ({ getMyAssessments: vi.fn() }))

import { getMyAssessments } from '@/api/riskScorer'
import RiwayatView from '@/views/RiwayatView.vue'

const row = (uuid) => ({
  uuid,
  total_score: 20,
  risk_level: 'rendah',
  is_overridden: false,
  platform: { id: 1, name: 'Marketplace' },
  product_category: { id: 1, name: 'Fashion' },
  store_name: `Toko ${uuid}`,
  created_at: '2026-11-29T10:00:00+07:00',
})

describe('RiwayatView', () => {
  it('appends the next page on "Muat lebih banyak" and hides it on the last page', async () => {
    getMyAssessments
      .mockResolvedValueOnce({ data: [row('a')], meta: { current_page: 1, last_page: 2 } })
      .mockResolvedValueOnce({ data: [row('b')], meta: { current_page: 2, last_page: 2 } })
    const w = mount(RiwayatView, { global: { stubs: { RouterLink: RouterLinkStub } } })
    await flushPromises()

    await w.findAll('button').find((b) => b.text() === 'Muat lebih banyak').trigger('click')
    await flushPromises()

    expect(getMyAssessments).toHaveBeenLastCalledWith({ page: 2 })
    expect(w.text()).toContain('Toko a')
    expect(w.text()).toContain('Toko b')
    expect(w.findAll('button').some((b) => b.text() === 'Muat lebih banyak')).toBe(false)
  })
})
