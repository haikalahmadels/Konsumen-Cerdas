import { useReducedMotion } from '@/composables/useReducedMotion'

// Motion directives for UI Sinematik (CSS in assets/main.css). Each one shows the final state at once under
// prefers-reduced-motion, and hover-driven effects run only on fine pointers so touch screens never miss content.
// Import as vSplit/vSpotlight/... inside <script setup>, or use the global v-split/v-spotlight/... names.

const finePointer = () => !!window.matchMedia?.('(hover: hover) and (pointer: fine)').matches

// Calls show() once the element is on screen (or at once without IntersectionObserver / with reduced motion).
export function onVisible(el, show) {
  if (!el) return null // nothing rendered to watch; observe(null) would throw and stall every later render
  if (useReducedMotion().value || typeof IntersectionObserver === 'undefined') {
    show()
    return null
  }
  const observer = new IntersectionObserver(
    (entries, obs) => {
      if (!entries.some((e) => e.isIntersecting)) return
      show()
      obs.unobserve(el)
    },
    { threshold: 0.15 },
  )
  observer.observe(el)
  return observer
}

// v-split: headline words rise in one after another. Screen readers get the sentence once via aria-label.
export const split = {
  mounted(el) {
    el.setAttribute('aria-label', el.textContent.replace(/\s+/g, ' ').trim())
    let i = 0
    const walk = (node) => {
      for (const child of [...node.childNodes]) {
        if (child.nodeType === Node.TEXT_NODE) {
          const frag = document.createDocumentFragment()
          for (const part of child.textContent.split(/(\s+)/)) {
            if (!part) continue
            if (!part.trim()) {
              frag.append(part)
              continue
            }
            const outer = document.createElement('span')
            outer.className = 'split-word'
            outer.setAttribute('aria-hidden', 'true')
            const inner = document.createElement('span')
            inner.textContent = part
            inner.style.setProperty('--i', i++)
            outer.append(inner)
            frag.append(outer)
          }
          child.replaceWith(frag)
        } else if (child.nodeType === Node.ELEMENT_NODE && child.tagName !== 'BR') {
          walk(child)
        }
      }
    }
    walk(el)
    el.classList.add('split')
    el._splitObserver = onVisible(el, () => el.classList.add('split-in'))
  },
  unmounted(el) {
    el._splitObserver?.disconnect()
  },
}

// v-spotlight: a soft light follows the pointer (CSS reads --x/--y).
export const spotlight = {
  mounted(el) {
    el.classList.add('spotlight')
    if (!finePointer()) return
    el._spot = (e) => {
      const r = el.getBoundingClientRect()
      el.style.setProperty('--x', `${e.clientX - r.left}px`)
      el.style.setProperty('--y', `${e.clientY - r.top}px`)
    }
    el.addEventListener('pointermove', el._spot)
  },
  unmounted(el) {
    if (el._spot) el.removeEventListener('pointermove', el._spot)
  },
}

// v-magnetic="0.25": the element leans toward the pointer while it is over it.
export const magnetic = {
  mounted(el, binding) {
    const strength = typeof binding.value === 'number' ? binding.value : 0.25
    if (!finePointer() || strength <= 0) return
    el._magMove = (e) => {
      if (useReducedMotion().value) return
      const r = el.getBoundingClientRect()
      const x = (e.clientX - r.left - r.width / 2) * strength
      const y = (e.clientY - r.top - r.height / 2) * strength
      el.style.transform = `translate(${x}px, ${y}px)`
    }
    el._magLeave = () => {
      el.style.transform = ''
    }
    el.addEventListener('pointermove', el._magMove)
    el.addEventListener('pointerleave', el._magLeave)
  },
  unmounted(el) {
    if (!el._magMove) return
    el.removeEventListener('pointermove', el._magMove)
    el.removeEventListener('pointerleave', el._magLeave)
  },
}

// v-press: squeeze on press, spring back on release (pure CSS on :active).
export const press = {
  mounted(el) {
    el.classList.add('press')
  },
}

export { split as vSplit, spotlight as vSpotlight, magnetic as vMagnetic, press as vPress }
