import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('@/api/riskScorer', () => ({ getAssessment: vi.fn() }))
vi.mock('vue-router', async (orig) => ({ ...(await orig()), useRoute: () => ({ params: { uuid: 'abc' } }) }))

import { getAssessment } from '@/api/riskScorer'
import HasilView from '@/views/cek-toko/HasilView.vue'

const answer = (code, option, risk_value) => ({ code, question: `Pertanyaan ${code}?`, option, weight: 0.1, risk_value, weighted_score: 0 })

const tinggi = {
  uuid: 'abc',
  total_score: 35,
  risk_level: 'tinggi',
  is_overridden: true,
  message: 'Sebaiknya jangan bertransaksi. Ada beberapa tanda bahaya.',
  override_reason: 'Penjual meminta transfer ke rekening pribadi dan mengajak bertransaksi di luar platform.',
  disclaimer: 'Hasil ini adalah indikasi risiko, bukan vonis bahwa toko melakukan penipuan.',
  answers: [
    answer('I1', '2 tahun atau lebih', 0),
    answer('I2', 'Sebagian', 40),
    answer('I4', 'Transfer ke rekening pribadi', 100),
    answer('I6', 'Ada', 100),
  ],
  reasons: [
    { code: 'I4', explanation: 'Transfer ke rekening pribadi tidak dilindungi.' },
    { code: 'I6', explanation: 'Ajakan pindah ke WhatsApp.' },
  ],
  recommended_modules: [],
}

const mountView = async () => {
  const w = mount(HasilView, { global: { stubs: { RouterLink: RouterLinkStub } } })
  await flushPromises()
  return w
}

beforeEach(() => {
  window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} })
  getAssessment.mockReset()
})

describe('HasilView', () => {
  it('renders a tinggi override result with reasons, positives and disclaimer', async () => {
    getAssessment.mockResolvedValue(tinggi)
    const w = await mountView()

    expect(w.find('svg[data-mood]').attributes('data-mood')).toBe('caution')
    expect(w.text()).toContain(tinggi.override_reason)
    expect(w.findAll('[data-variant="warning"]').map((r) => r.text())).toEqual([
      expect.stringMatching(/^Pertanyaan I4\?\s*Transfer ke rekening pribadi/),
      expect.stringMatching(/^Pertanyaan I6\?\s*Ada/),
    ])
    expect(w.findAll('[data-variant="positive"]').map((r) => r.text())).toEqual(['Pertanyaan I1?2 tahun atau lebih'])
    expect(w.text()).toContain(tinggi.disclaimer)
    expect(w.text()).not.toContain('Modul yang disarankan')
  })

  it('uses a happy Kiko and no override line for rendah', async () => {
    getAssessment.mockResolvedValue({ ...tinggi, risk_level: 'rendah', total_score: 10, is_overridden: false, override_reason: null, reasons: [] })
    const w = await mountView()
    expect(w.find('svg[data-mood]').attributes('data-mood')).toBe('happy')
    expect(w.text()).not.toContain('Penjual meminta')
    expect(w.find('[data-burst]').exists()).toBe(true)
  })

  it('celebrates only a low risk', async () => {
    getAssessment.mockResolvedValue(tinggi)
    const w = await mountView()
    expect(w.find('[data-burst]').exists()).toBe(false)
  })

  it('shows recommended modules when present', async () => {
    getAssessment.mockResolvedValue({ ...tinggi, recommended_modules: [{ slug: 'bayar-aman', title: 'Memilih Metode Pembayaran yang Aman' }] })
    const w = await mountView()
    expect(w.text()).toContain('Memilih Metode Pembayaran yang Aman')
  })

  it('shows a not-found state', async () => {
    getAssessment.mockRejectedValue({ status: 404, message: 'Data tidak ditemukan.', errors: {} })
    const w = await mountView()
    expect(w.text()).toContain('Hasil tidak ditemukan.')
  })
})
