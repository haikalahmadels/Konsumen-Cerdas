import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('@/api/adminQuestions', () => ({
  getAdminQuestions: vi.fn(),
  createQuestion: vi.fn(),
  updateQuestion: vi.fn(),
  deleteQuestion: vi.fn(),
  downloadEvaluationCsv: vi.fn(),
  downloadItemsCsv: vi.fn(),
}))
vi.mock('vue-router', async (orig) => ({ ...(await orig()), useRoute: () => ({ params: {} }), useRouter: () => ({ push: vi.fn(), replace: vi.fn() }) }))

import { createQuestion, downloadEvaluationCsv, downloadItemsCsv } from '@/api/adminQuestions'
import SoalFormView from '@/views/admin/SoalFormView.vue'
import EvaluasiAdminView from '@/views/admin/EvaluasiAdminView.vue'

const opts = { global: { stubs: { RouterLink: RouterLinkStub } }, attachTo: document.body }

beforeEach(() => {
  vi.resetAllMocks()
  window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} })
})

async function fill(w, { emptyOption = false, correct = 'B' } = {}) {
  await w.find('#soal-question').setValue('Apa kesimpulan paling tepat?')
  for (const l of ['A', 'B', 'C', 'D']) await w.find(`#soal-option-${l}`).setValue(emptyOption && l === 'C' ? '' : `Pilihan ${l}`)
  if (correct) await w.find(`#soal-correct-${correct}`).setValue(true)
}

describe('SoalFormView', () => {
  it('blocks saving with an empty option', async () => {
    const w = mount(SoalFormView, opts)
    await flushPromises()
    await fill(w, { emptyOption: true })
    await w.find('form').trigger('submit')
    expect(createQuestion).not.toHaveBeenCalled()
    expect(w.text()).toContain('Isi semua teks pilihan.')
    w.unmount()
  })

  it('blocks saving without a correct answer', async () => {
    const w = mount(SoalFormView, opts)
    await flushPromises()
    await fill(w, { correct: null })
    await w.find('form').trigger('submit')
    expect(createQuestion).not.toHaveBeenCalled()
    expect(w.text()).toContain('Tandai tepat satu jawaban benar.')
    w.unmount()
  })

  it('sends four labelled options with exactly one correct', async () => {
    createQuestion.mockResolvedValue({ id: 9 })
    const w = mount(SoalFormView, opts)
    await flushPromises()
    await fill(w)
    await w.find('form').trigger('submit')
    await flushPromises()
    const body = createQuestion.mock.calls[0][0]
    expect(body.options).toEqual(['A', 'B', 'C', 'D'].map((l) => ({ label: l, option_text: `Pilihan ${l}`, is_correct: l === 'B' })))
    expect(body.question_text).toBe('Apa kesimpulan paling tepat?')
    w.unmount()
  })
})

describe('EvaluasiAdminView', () => {
  it('downloads only completed participants by default', async () => {
    downloadEvaluationCsv.mockResolvedValue({ blob: new Blob(['x']), filename: 'evaluasi-konsumencerdas-2026-11-29.csv' })
    URL.createObjectURL = vi.fn(() => 'blob:x')
    URL.revokeObjectURL = vi.fn()
    const w = mount(EvaluasiAdminView, opts)
    await w.findAll('button').find((b) => b.text().includes('Unduh CSV')).trigger('click')
    await flushPromises()
    expect(downloadEvaluationCsv).toHaveBeenCalledWith(true)
    w.unmount()
  })

  it('downloads the per-item matrix for the chosen test and date range', async () => {
    downloadItemsCsv.mockResolvedValue({ blob: new Blob(['x']), filename: 'butir-post-2026-11-29.csv' })
    URL.createObjectURL = vi.fn(() => 'blob:x')
    URL.revokeObjectURL = vi.fn()
    const w = mount(EvaluasiAdminView, opts)
    await w.find('#items-type').setValue('post')
    await w.find('#items-from').setValue('2026-11-01')
    await w.findAll('button').find((b) => b.text().includes('Unduh jawaban per butir')).trigger('click')
    await flushPromises()
    expect(downloadItemsCsv).toHaveBeenCalledWith({ type: 'post', from: '2026-11-01', to: undefined })
    w.unmount()
  })
})
