import { onVisible } from './motion'

// v-reveal / v-reveal="{ delay: 60 }": fade up once, the first time the element enters the viewport.
// v-reveal="{ stagger: 70 }": the direct children fade up one after another (0, 70, 140 ms…) when the group shows.
export const reveal = {
  mounted(el, binding) {
    const { delay = 0, stagger } = binding.value ?? {}
    const targets = stagger ? [...el.children] : [el]
    targets.forEach((t, i) => {
      t.classList.add('reveal')
      const ms = stagger ? i * stagger : delay
      if (stagger || ms) t.style.transitionDelay = `${ms}ms`
    })
    el._revealObserver = onVisible(el, () => targets.forEach((t) => t.classList.add('reveal-in')))
  },
  unmounted(el) {
    el._revealObserver?.disconnect()
  },
}

export { reveal as vReveal }
