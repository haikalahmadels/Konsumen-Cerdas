import { mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

beforeEach(() => {
  localStorage.clear()
  window.matchMedia = vi.fn().mockReturnValue({ matches: false, addEventListener() {}, removeEventListener() {} })
  vi.resetModules()
})

describe('ThemeToggle', () => {
  it('selects "Gelap" and marks it checked', async () => {
    const { default: ThemeToggle } = await import('@/components/ThemeToggle.vue')
    const wrapper = mount(ThemeToggle)
    const dark = wrapper.findAll('[role="radio"]').find((b) => b.text().includes('Gelap'))
    await dark.trigger('click')
    expect(dark.attributes('aria-checked')).toBe('true')
    expect(document.documentElement.classList.contains('dark')).toBe(true)
  })

  it('starts on "Gelap" when nothing is stored', async () => {
    const { default: ThemeToggle } = await import('@/components/ThemeToggle.vue')
    const wrapper = mount(ThemeToggle)
    const dark = wrapper.findAll('[role="radio"]').find((b) => b.text().includes('Gelap'))
    expect(dark.attributes('aria-checked')).toBe('true')
  })

  it('compact mode hides labels visually but keeps them for screen readers', async () => {
    const { default: ThemeToggle } = await import('@/components/ThemeToggle.vue')
    const wrapper = mount(ThemeToggle, { props: { compact: true } })
    expect(wrapper.find('[role="radiogroup"]').attributes('aria-label')).toBe('Tema tampilan')
    expect(wrapper.findAll('.sr-only').length).toBe(3)
  })
})
