import { mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

let observers = []

class FakeObserver {
  constructor(cb) {
    this.cb = cb
    this.observed = []
    this.unobserve = vi.fn()
    observers.push(this)
  }
  observe(el) {
    this.observed.push(el)
  }
  disconnect() {}
  fire(el) {
    this.cb([{ isIntersecting: true, target: el }], this)
  }
}

function setReducedMotion(on) {
  window.matchMedia = vi.fn().mockReturnValue({ matches: on, addEventListener() {}, removeEventListener() {} })
}

async function mountWithReveal() {
  vi.resetModules()
  const { reveal } = await import('@/directives/reveal')
  return mount({ template: '<div v-reveal>hi</div>' }, { global: { directives: { reveal } } })
}

beforeEach(() => {
  observers = []
  window.IntersectionObserver = FakeObserver
})

describe('v-reveal', () => {
  it('reveals once on first intersection and stops observing', async () => {
    setReducedMotion(false)
    const wrapper = await mountWithReveal()
    const el = wrapper.element
    expect(el.classList.contains('reveal')).toBe(true)
    expect(el.classList.contains('reveal-in')).toBe(false)
    observers[0].fire(el)
    expect(el.classList.contains('reveal-in')).toBe(true)
    expect(observers[0].unobserve).toHaveBeenCalledWith(el)
  })

  it('shows content immediately with reduced motion and creates no observer', async () => {
    setReducedMotion(true)
    const wrapper = await mountWithReveal()
    expect(wrapper.element.classList.contains('reveal-in')).toBe(true)
    expect(observers.length).toBe(0)
  })
})
