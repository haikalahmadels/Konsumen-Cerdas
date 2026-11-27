import { mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import BaseButton from '@/components/BaseButton.vue'
import Disclaimer from '@/components/Disclaimer.vue'
import Skeleton from '@/components/Skeleton.vue'
import EmptyState from '@/components/EmptyState.vue'

afterEach(() => vi.useRealTimers())

describe('BaseButton', () => {
  it('is busy and disabled while loading', () => {
    const w = mount(BaseButton, { props: { loading: true }, slots: { default: 'Simpan' } })
    const btn = w.find('button')
    expect(btn.attributes('aria-busy')).toBe('true')
    expect(btn.attributes('disabled')).toBeDefined()
  })

  it('emits click when enabled', async () => {
    const w = mount(BaseButton, { slots: { default: 'Simpan' } })
    await w.find('button').trigger('click')
    expect(w.emitted('click')).toHaveLength(1)
  })
})

describe('Disclaimer', () => {
  it('renders the exact PRD disclaimer copy', () => {
    const w = mount(Disclaimer)
    expect(w.text()).toBe('Hasil ini adalah indikasi risiko, bukan vonis bahwa toko melakukan penipuan.')
  })
})

describe('Skeleton', () => {
  it('stays hidden for the first 300ms to avoid flashing, then appears', async () => {
    vi.useFakeTimers()
    const w = mount(Skeleton, { props: { shape: 'line' } })
    expect(w.attributes('aria-busy')).toBe('true')
    expect(w.find('[data-skeleton]').exists()).toBe(false)
    vi.advanceTimersByTime(300)
    await w.vm.$nextTick()
    expect(w.find('[data-skeleton]').exists()).toBe(true)
  })
})

describe('EmptyState', () => {
  it('renders title, description, and a mascot slot', () => {
    const w = mount(EmptyState, {
      props: { title: 'Belum ada riwayat', description: 'Coba cek toko pertama kamu.' },
      slots: { mascot: '<i data-m />' },
    })
    expect(w.text()).toContain('Belum ada riwayat')
    expect(w.find('[data-m]').exists()).toBe(true)
  })
})
