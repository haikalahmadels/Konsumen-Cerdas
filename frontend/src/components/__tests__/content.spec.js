import { nextTick } from 'vue'
import { useReducedMotion } from '@/composables/useReducedMotion'
import { mount, RouterLinkStub } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import StepProgress from '@/components/StepProgress.vue'
import ModuleCard from '@/components/ModuleCard.vue'
import StatCard from '@/components/StatCard.vue'

describe('StepProgress', () => {
  it('shows the step text and progressbar values', () => {
    const w = mount(StepProgress, { props: { current: 2, total: 4 } })
    expect(w.text()).toContain('Langkah 2 dari 4')
    const bar = w.find('[role="progressbar"]')
    expect(bar.attributes('aria-valuenow')).toBe('2')
    expect(bar.attributes('aria-valuemax')).toBe('4')
  })
})

describe('ModuleCard', () => {
  it('shows a completed marker with accessible text', () => {
    const w = mount(ModuleCard, {
      props: { title: '9 Hak Dasar Konsumen', category: 'hak_konsumen', summary: 'Kenali hak kamu.', readingMinutes: 4, completed: true, to: '/edukasi/hak' },
      global: { stubs: { RouterLink: RouterLinkStub } },
    })
    expect(w.text()).toContain('9 Hak Dasar Konsumen')
    expect(w.text()).toContain('4 menit')
    expect(w.text()).toContain('Selesai')
  })
})

describe('StatCard', () => {
  it('renders label and exposes the final value to screen readers', () => {
    const w = mount(StatCard, { props: { label: 'Total penilaian', value: 184 } })
    expect(w.text()).toContain('Total penilaian')
    expect(w.find('.sr-only').text()).toBe('184')
  })

  it('follows a value that changes after it has started (data loaded, filter changed)', async () => {
    useReducedMotion().value = true // instant count, so the test reads the end value
    const w = mount(StatCard, { props: { label: 'Terdaftar', value: 0 } })
    await nextTick()
    expect(w.find('[aria-hidden="true"]').text()).toBe('0')
    await w.setProps({ value: 2 })
    expect(w.find('[aria-hidden="true"]').text()).toBe('2')
    useReducedMotion().value = false
  })
})
