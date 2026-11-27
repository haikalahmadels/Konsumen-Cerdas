import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

beforeEach(() => {
  vi.resetModules()
  vi.useFakeTimers()
})
afterEach(() => vi.useRealTimers())

describe('useToast', () => {
  it('removes a toast after 4000ms', async () => {
    const { useToast } = await import('@/composables/useToast')
    const { toasts, show } = useToast()
    show({ type: 'success', message: 'Draf tersimpan' })
    expect(toasts.value).toHaveLength(1)
    vi.advanceTimersByTime(4000)
    expect(toasts.value).toHaveLength(0)
  })

  it('dismiss removes a toast immediately', async () => {
    const { useToast } = await import('@/composables/useToast')
    const { toasts, show, dismiss } = useToast()
    const id = show({ type: 'info', message: 'Halo' })
    dismiss(id)
    expect(toasts.value).toHaveLength(0)
  })
})

describe('ToastHost', () => {
  it('announces errors assertively with role="alert" and others politely', async () => {
    const { useToast } = await import('@/composables/useToast')
    const { default: ToastHost } = await import('@/components/ToastHost.vue')
    const { show } = useToast()
    const w = mount(ToastHost)
    show({ type: 'error', message: 'Koneksi terputus.' })
    show({ type: 'success', message: 'Tersimpan' })
    await w.vm.$nextTick()
    const err = w.find('[role="alert"]')
    expect(err.text()).toContain('Koneksi terputus.')
    expect(w.find('[aria-live="polite"]').text()).toContain('Tersimpan')
    expect(w.find('button[aria-label="Tutup"]').exists()).toBe(true)
  })
})
