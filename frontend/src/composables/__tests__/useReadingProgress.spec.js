import { mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h, ref } from 'vue'
import { useReadingProgress } from '@/composables/useReadingProgress'

afterEach(() => vi.restoreAllMocks())

// Element whose top is `top` px from the viewport and which is `height` px tall, in a 800px-high window.
function harness(rect) {
  let progress
  const Comp = defineComponent({
    setup() {
      const el = ref(null)
      progress = useReadingProgress(el)
      return () => h('article', { ref: el })
    },
  })
  const w = mount(Comp, { attachTo: document.body })
  w.element.getBoundingClientRect = () => rect()
  return { w, progress: () => progress.value }
}

const fire = () => {
  window.dispatchEvent(new Event('scroll'))
  vi.runAllTimers()
}

describe('useReadingProgress', () => {
  it('goes from 0 at the top to 1 at the end of the article', () => {
    vi.useFakeTimers({ toFake: ['requestAnimationFrame'] })
    window.innerHeight = 800
    let top = 100
    const { progress } = harness(() => ({ top, height: 2000 }))

    fire()
    expect(progress()).toBe(0)
    top = -600 // halfway: scrolled 700 of the 1400 px that can be read past the fold
    fire()
    expect(progress()).toBeCloseTo(0.5, 1)
    top = -1300
    fire()
    expect(progress()).toBe(1)
    vi.useRealTimers()
  })

  it('removes its scroll listener on unmount', () => {
    const remove = vi.spyOn(window, 'removeEventListener')
    const { w } = harness(() => ({ top: 0, height: 1000 }))
    w.unmount()
    expect(remove).toHaveBeenCalledWith('scroll', expect.any(Function))
  })
})
