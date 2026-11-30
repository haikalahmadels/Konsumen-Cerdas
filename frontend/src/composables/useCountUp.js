import { ref, watch } from 'vue'
import { useReducedMotion } from './useReducedMotion'

// Counts value from 0 up to target.value with ease-out once start() is called. After that it follows the target:
// a new value (data loaded late, filter changed) counts from the number on screen to the new one.
export function useCountUp(target, { duration = 800 } = {}) {
  const reduced = useReducedMotion()
  const value = ref(0)
  let started = false
  let run = 0 // id of the latest animation; an older one stops when a newer one begins

  function animate(from, end) {
    const id = ++run
    if (reduced.value || duration <= 0) {
      value.value = end
      return
    }
    const t0 = performance.now()
    const step = (now) => {
      if (id !== run) return
      const p = Math.min((now - t0) / duration, 1)
      const eased = 1 - (1 - p) ** 3
      value.value = p === 1 ? end : Math.round((from + (end - from) * eased) * 100) / 100
      if (p < 1) requestAnimationFrame(step)
    }
    requestAnimationFrame(step)
  }

  function start() {
    started = true
    animate(value.value, target.value)
  }

  watch(target, (end) => {
    if (started) animate(value.value, end)
  })

  return { value, start }
}
