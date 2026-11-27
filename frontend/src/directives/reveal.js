import { useReducedMotion } from '@/composables/useReducedMotion'

// v-reveal / v-reveal="{ delay: 60 }": fade up once, the first time the element enters the viewport.
export const reveal = {
  mounted(el, binding) {
    el.classList.add('reveal')
    if (useReducedMotion().value || typeof IntersectionObserver === 'undefined') {
      el.classList.add('reveal-in')
      return
    }
    const delay = binding.value?.delay ?? 0
    if (delay) el.style.transitionDelay = `${delay}ms`
    const observer = new IntersectionObserver(
      (entries, obs) => {
        for (const entry of entries) {
          if (!entry.isIntersecting) continue
          entry.target.classList.add('reveal-in')
          obs.unobserve(entry.target)
        }
      },
      { threshold: 0.15 },
    )
    observer.observe(el)
    el._revealObserver = observer
  },
  unmounted(el) {
    el._revealObserver?.disconnect()
  },
}
