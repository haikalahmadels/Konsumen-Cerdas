import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { useReducedMotion } from '@/composables/useReducedMotion'
import { reveal } from '@/directives/reveal'
import { magnetic, press, spotlight, split } from '@/directives/motion'

const directives = { reveal, split, spotlight, magnetic, press }
const mountWith = (template) => mount({ template }, { global: { directives }, attachTo: document.body })
let finePointer = true

beforeEach(() => {
  finePointer = true
  window.matchMedia = vi.fn((q) => ({ matches: q.includes('pointer: fine') ? finePointer : false, addEventListener() {}, removeEventListener() {} }))
  useReducedMotion().value = false
})
afterEach(() => {
  useReducedMotion().value = false
  document.body.innerHTML = ''
})

describe('v-split', () => {
  it('wraps each word, keeps nested elements and labels the sentence', () => {
    const w = mountWith('<h1 v-split>Cek dulu, <em class="grad">baru bayar.</em></h1>')
    const h = w.find('h1')
    expect(h.findAll('.split-word')).toHaveLength(4)
    expect(h.find('em.grad').findAll('.split-word')).toHaveLength(2)
    expect(h.attributes('aria-label')).toBe('Cek dulu, baru bayar.')
    expect(h.text().replace(/\s+/g, ' ')).toBe('Cek dulu, baru bayar.')
  })

  it('shows the final state at once with reduced motion', () => {
    useReducedMotion().value = true
    const w = mountWith('<h1 v-split>Cek dulu</h1>')
    expect(w.find('h1').classes()).toContain('split-in')
  })
})

describe('v-reveal stagger', () => {
  it('reveals each child with a growing delay', () => {
    const w = mountWith('<ul v-reveal="{ stagger: 70 }"><li>a</li><li>b</li><li>c</li></ul>')
    const delays = w.findAll('li').map((li) => li.element.style.transitionDelay)
    expect(delays).toEqual(['0ms', '70ms', '140ms'])
    expect(w.findAll('li').every((li) => li.classes().includes('reveal'))).toBe(true)
  })

  it('is visible at once with reduced motion', () => {
    useReducedMotion().value = true
    const w = mountWith('<ul v-reveal="{ stagger: 70 }"><li>a</li><li>b</li></ul>')
    expect(w.findAll('li').every((li) => li.classes().includes('reveal-in'))).toBe(true)
  })
})

describe('v-spotlight', () => {
  it('tracks the pointer on fine pointers', async () => {
    const w = mountWith('<div v-spotlight>x</div>')
    const el = w.find('div').element
    el.getBoundingClientRect = () => ({ left: 0, top: 0, width: 100, height: 50 })
    el.dispatchEvent(new MouseEvent('pointermove', { clientX: 30, clientY: 12 }))
    expect(el.style.getPropertyValue('--x')).toBe('30px')
    expect(el.style.getPropertyValue('--y')).toBe('12px')
    expect(w.find('div').classes()).toContain('spotlight')
  })

  it('does nothing on coarse pointers', () => {
    finePointer = false
    const w = mountWith('<div v-spotlight>x</div>')
    const el = w.find('div').element
    el.dispatchEvent(new MouseEvent('pointermove', { clientX: 30, clientY: 12 }))
    expect(el.style.getPropertyValue('--x')).toBe('')
  })
})

describe('v-magnetic', () => {
  it('moves toward the pointer and resets on leave', () => {
    const w = mountWith('<button v-magnetic>x</button>')
    const el = w.find('button').element
    el.getBoundingClientRect = () => ({ left: 0, top: 0, width: 100, height: 40 })
    el.dispatchEvent(new MouseEvent('pointermove', { clientX: 100, clientY: 20 }))
    expect(el.style.transform).toMatch(/^translate\(12\.5px(, 0px)?\)$/) // jsdom drops a zero y
    el.dispatchEvent(new MouseEvent('pointerleave'))
    expect(el.style.transform).toBe('')
  })

  it('stays still with reduced motion', () => {
    useReducedMotion().value = true
    const w = mountWith('<button v-magnetic>x</button>')
    const el = w.find('button').element
    el.getBoundingClientRect = () => ({ left: 0, top: 0, width: 100, height: 40 })
    el.dispatchEvent(new MouseEvent('pointermove', { clientX: 100, clientY: 20 }))
    expect(el.style.transform).toBe('')
  })
})

describe('v-press', () => {
  it('adds the press class', () => {
    expect(mountWith('<button v-press>x</button>').find('button').classes()).toContain('press')
  })
})
