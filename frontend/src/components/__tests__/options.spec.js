import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { nextTick } from 'vue'
import OptionGroup from '@/components/OptionGroup.vue'

const options = [
  { value: 1, label: '2 tahun atau lebih' },
  { value: 2, label: '1–2 tahun' },
  { value: 3, label: 'Kurang dari 3 bulan' },
]

function setup(modelValue = null) {
  return mount(OptionGroup, {
    props: { modelValue, options, name: 'I1', 'onUpdate:modelValue': (v) => w.setProps({ modelValue: v }) },
    attachTo: document.body,
  })
}
let w

describe('OptionGroup keyboard', () => {
  it('has exactly one tab stop', () => {
    w = setup()
    expect(w.findAll('[tabindex="0"]')).toHaveLength(1)
  })

  it('ArrowDown moves focus and selection to the next option', async () => {
    w = setup(1)
    const radios = w.findAll('[role="radio"]')
    await radios[0].trigger('keydown', { key: 'ArrowDown' })
    await nextTick()
    expect(w.emitted('update:modelValue').at(-1)).toEqual([2])
    expect(document.activeElement).toBe(radios[1].element)
  })

  it('ArrowUp on the first option wraps to the last', async () => {
    w = setup(1)
    await w.findAll('[role="radio"]')[0].trigger('keydown', { key: 'ArrowUp' })
    expect(w.emitted('update:modelValue').at(-1)).toEqual([3])
  })

  it('Space selects the focused option', async () => {
    w = setup()
    await w.findAll('[role="radio"]')[1].trigger('keydown', { key: ' ' })
    expect(w.emitted('update:modelValue').at(-1)).toEqual([2])
  })

  it('marks the selected option aria-checked', () => {
    w = setup(3)
    const checked = w.findAll('[role="radio"]').filter((r) => r.attributes('aria-checked') === 'true')
    expect(checked).toHaveLength(1)
    expect(checked[0].text()).toContain('Kurang dari 3 bulan')
    expect(checked[0].attributes('data-selected')).toBe('true')
    expect(w.findAll('[data-selected]')).toHaveLength(1)
  })
})
