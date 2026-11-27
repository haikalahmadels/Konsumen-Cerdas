import { ref } from 'vue'
import { useReducedMotion } from './useReducedMotion'

// Counts value from 0 up to target.value with ease-out once start() is called.
export function useCountUp(target, { duration = 800 } = {}) {
  const reduced = useReducedMotion()
  const value = ref(0)

  function start() {
    const end = target.value
    if (reduced.value || duration <= 0) {
      value.value = end
      return
    }
    const t0 = performance.now()
    const step = (now) => {
      const p = Math.min((now - t0) / duration, 1)
      const eased = 1 - (1 - p) ** 3
      value.value = p === 1 ? end : Math.round(end * eased * 100) / 100
      if (p < 1) requestAnimationFrame(step)
    }
    requestAnimationFrame(step)
  }

  return { value, start }
}
