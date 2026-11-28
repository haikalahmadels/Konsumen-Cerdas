import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('@/api/evaluation', () => ({ submitSus: vi.fn(), getProgress: vi.fn() }))

import { submitSus } from '@/api/evaluation'
import SusView from '@/views/tes/SusView.vue'
import LikertGroup from '@/components/LikertGroup.vue'

beforeEach(() => {
  setActivePinia(createPinia())
  vi.resetAllMocks()
  window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} })
})

describe('SusView', () => {
  it('enables submit only after all 10 statements and sends q1–q10', async () => {
    submitSus.mockResolvedValue({ sus_score: 75 })
    const w = mount(SusView, { global: { stubs: { RouterLink: RouterLinkStub } }, attachTo: document.body })
    const submit = () => w.findAll('button').find((b) => b.text() === 'Kirim kuesioner')
    const groups = w.findAll('[role="radiogroup"]')
    expect(groups).toHaveLength(10)

    for (let i = 0; i < 9; i++) await groups[i].findAll('[role="radio"]')[i % 2 ? 1 : 3].trigger('click')
    expect(submit().attributes('disabled')).toBeDefined()
    expect(w.text()).toContain('9 dari 10 dijawab')

    await groups[9].findAll('[role="radio"]')[1].trigger('click')
    await submit().trigger('click')
    await flushPromises()
    expect(submitSus).toHaveBeenCalledWith({ q1: 4, q2: 2, q3: 4, q4: 2, q5: 4, q6: 2, q7: 4, q8: 2, q9: 4, q10: 2 })
    expect(w.text()).toContain('75')
  })
})

describe('LikertGroup', () => {
  it('names each choice with its label and moves with arrow keys', async () => {
    const w = mount(LikertGroup, { props: { modelValue: 3, label: 'Pernyataan 1', name: 'q1' }, attachTo: document.body })
    const radios = w.findAll('[role="radio"]')
    expect(radios[0].attributes('aria-label')).toBe('1 · Sangat tidak setuju')
    expect(radios[4].attributes('aria-label')).toBe('5 · Sangat setuju')
    await radios[2].trigger('keydown', { key: 'ArrowRight' })
    expect(w.emitted('update:modelValue').at(-1)).toEqual([4])
    w.unmount()
  })
})
