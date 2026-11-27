import { ref } from 'vue'

const media = typeof window !== 'undefined' && window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null
const reduced = ref(!!media?.matches)
media?.addEventListener?.('change', () => {
  reduced.value = !!media.matches
})

export function useReducedMotion() {
  return reduced
}
