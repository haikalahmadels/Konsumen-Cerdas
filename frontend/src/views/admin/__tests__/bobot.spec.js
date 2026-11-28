import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('@/api/adminIndicators', () => ({ getAdminIndicators: vi.fn(), updateWeights: vi.fn() }))

import { getAdminIndicators, updateWeights } from '@/api/adminIndicators'
import BobotView from '@/views/admin/BobotView.vue'

const indicators = [
  { id: 1, code: 'I1', question: 'Usia toko?', weight: 0.5, is_active: true },
  { id: 2, code: 'I2', question: 'Kontak?', weight: 0.5, is_active: true },
  { id: 3, code: 'I3', question: 'Nonaktif?', weight: 0, is_active: false },
]

async function mountView() {
  const w = mount(BobotView)
  await flushPromises()
  return w
}

const submit = (w) => w.findAll('button').find((b) => b.text() === 'Simpan bobot')

beforeEach(() => {
  vi.resetAllMocks()
  getAdminIndicators.mockResolvedValue({ data: indicators, meta: { weight_total: 1 } })
})

describe('BobotView', () => {
  it('lists only active indicators and shows a live total', async () => {
    const w = await mountView()
    expect(w.findAll('input').filter((i) => /^bobot-\d+$/.test(i.attributes('id')))).toHaveLength(2)
    await w.find('#bobot-1').setValue('0.4')
    expect(w.text()).toContain('Total bobot: 0,9000')
  })

  it('blocks saving when the total is not 1', async () => {
    const w = await mountView()
    await w.find('#bobot-1').setValue('0.4')
    await w.find('#bobot-cr').setValue('0.05')
    expect(submit(w).attributes('disabled')).toBeDefined()
  })

  it('blocks saving and explains when CR is 0.10 or more', async () => {
    const w = await mountView()
    await w.find('#bobot-cr').setValue('0.12')
    await w.find('#bobot-cr').trigger('blur')
    expect(w.text()).toContain('Consistency ratio harus di bawah 0,10.')
    expect(submit(w).attributes('disabled')).toBeDefined()
  })

  it('sends all weights at once when valid', async () => {
    updateWeights.mockResolvedValue({ data: indicators })
    const w = await mountView()
    await w.find('#bobot-1').setValue('0.6')
    await w.find('#bobot-2').setValue('0.4')
    await w.find('#bobot-cr').setValue('0.064')
    await w.find('#bobot-note').setValue('AHP 4 pakar')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(updateWeights).toHaveBeenCalledWith({
      weights: [
        { id: 1, weight: 0.6 },
        { id: 2, weight: 0.4 },
      ],
      consistency_ratio: 0.064,
      note: 'AHP 4 pakar',
    })
  })
})
