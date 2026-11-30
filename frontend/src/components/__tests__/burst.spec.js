import { mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { useReducedMotion } from '@/composables/useReducedMotion'
import ParticleBurst from '@/components/ParticleBurst.vue'

afterEach(() => (useReducedMotion().value = false))

describe('ParticleBurst', () => {
  it('draws on a decorative canvas', () => {
    useReducedMotion().value = false
    HTMLCanvasElement.prototype.getContext = vi.fn(() => null) // jsdom has no 2D canvas: must not throw
    const w = mount(ParticleBurst)
    expect(w.find('[data-burst]').attributes('aria-hidden')).toBe('true')
    expect(w.find('canvas').exists()).toBe(true)
  })

  it('draws nothing with reduced motion', () => {
    useReducedMotion().value = true
    const w = mount(ParticleBurst)
    expect(w.find('canvas').exists()).toBe(false)
  })
})
