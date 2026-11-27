import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { ref } from 'vue'

function setReducedMotion(on) {
  window.matchMedia = vi.fn().mockReturnValue({ matches: on, addEventListener() {}, removeEventListener() {} })
}

async function load() {
  vi.resetModules()
  return (await import('@/composables/useCountUp')).useCountUp
}

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['requestAnimationFrame', 'performance', 'Date', 'setTimeout'] })
})
afterEach(() => vi.useRealTimers())

describe('useCountUp', () => {
  it('stays at 0 until started, then reaches the target after the duration', async () => {
    setReducedMotion(false)
    const useCountUp = await load()
    const { value, start } = useCountUp(ref(80), { duration: 800 })
    expect(value.value).toBe(0)
    start()
    vi.advanceTimersByTime(400)
    expect(value.value).toBeGreaterThan(0)
    expect(value.value).toBeLessThan(80)
    vi.advanceTimersByTime(500)
    expect(value.value).toBe(80)
  })

  it('jumps to the target immediately when reduced motion is on', async () => {
    setReducedMotion(true)
    const useCountUp = await load()
    const { value, start } = useCountUp(ref(35))
    start()
    expect(value.value).toBe(35)
  })
})
