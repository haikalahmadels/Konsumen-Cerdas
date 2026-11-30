import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ChartPanel from '@/components/ChartPanel.vue'
import BarList from '@/components/BarList.vue'
import DateRangeFilter from '@/components/DateRangeFilter.vue'

describe('ChartPanel', () => {
  const props = { title: 'Distribusi risiko', summary: 'Rendah 71, sedang 53, tinggi 60', columns: ['Tingkat', 'Jumlah'], rows: [['Rendah', 71], ['Tinggi', 60]] }

  it('toggles a table with the same numbers', async () => {
    const w = mount(ChartPanel, { props, slots: { default: '<div data-chart />' } })
    const toggle = w.find('button')
    expect(toggle.attributes('aria-expanded')).toBe('false')
    expect(w.find('table').exists()).toBe(false)
    await toggle.trigger('click')
    expect(toggle.attributes('aria-expanded')).toBe('true')
    expect(w.find('caption').text()).toBe('Distribusi risiko')
    expect(w.findAll('tbody tr').map((r) => r.text())).toEqual(['Rendah71', 'Tinggi60'])
  })

  it('names the chart for screen readers and shows an empty message', () => {
    expect(mount(ChartPanel, { props }).find('[role="img"]').attributes('aria-label')).toBe(props.summary)
    const empty = mount(ChartPanel, { props: { ...props, empty: true } })
    expect(empty.text()).toContain('Belum ada data untuk rentang ini.')
    expect(empty.find('[data-chart]').exists()).toBe(false)
  })
})

describe('ChartPanel without data', () => {
  const props = { title: 'Simulasi ulasan', summary: '0 sesi', columns: ['Tanda bahaya', 'Terlewat'], rows: [], empty: true }
  let observe
  beforeEach(() => {
    observe = vi.fn()
    window.IntersectionObserver = vi.fn(function (cb) { this.observe = (el) => { observe(el); cb([{ isIntersecting: true }], this) }; this.unobserve = vi.fn(); this.disconnect = vi.fn() })
  })
  afterEach(() => delete window.IntersectionObserver)

  it('mounts empty without watching a chart area that does not exist, and draws once data arrives', async () => {
    const w = mount(ChartPanel, { props, slots: { default: '<div data-chart />' } })
    expect(observe).not.toHaveBeenCalled()
    expect(w.text()).toContain('Belum ada data')
    await w.setProps({ empty: false, rows: [['Usia toko', 3]] })
    await w.vm.$nextTick()
    expect(observe).toHaveBeenCalledTimes(1)
    expect(w.find('[data-chart]').exists()).toBe(true)
  })
})

describe('BarList', () => {
  it('shows values as text and scales bars to the max', () => {
    const w = mount(BarList, {
      props: { items: [{ label: 'Elektronik', value: 54.2, display: '54,2 · 48 penilaian' }, { label: 'Fashion', value: 27.1 }], max: 100, color: '#257de0' },
    })
    expect(w.text()).toContain('54,2 · 48 penilaian')
    expect(w.text()).toContain('27,1')
    const bars = w.findAll('[data-bar]')
    expect(bars[0].attributes('style')).toContain('width: 54.2%')
    expect(bars[1].attributes('style')).toContain('width: 27.1%')
  })

  it('lets an item carry its own colour', () => {
    const w = mount(BarList, { props: { items: [{ label: 'Tinggi', value: 5, color: 'var(--risk-high)' }, { label: 'Lain', value: 3 }], color: '#257de0' } })
    const bars = w.findAll('[data-bar]')
    expect(bars[0].attributes('style')).toContain('var(--risk-high)')
    expect(bars[1].attributes('style')).toContain('rgb(37, 125, 224)')
  })
})

describe('DateRangeFilter', () => {
  beforeEach(() => {
    vi.useFakeTimers({ toFake: ['Date'] })
    vi.setSystemTime(new Date('2026-11-29T10:00:00+07:00'))
  })
  afterEach(() => vi.useRealTimers())

  const base = { from: '2026-05-29', to: '2026-11-29', realOnly: false }

  it('emits a 12-month range from a preset', async () => {
    const w = mount(DateRangeFilter, { props: { modelValue: base } })
    await w.findAll('[role="radio"]').find((c) => c.text() === '12 bulan').trigger('click')
    expect(w.emitted('update:modelValue').at(-1)).toEqual([{ from: '2025-11-29', to: '2026-11-29', realOnly: false }])
  })

  it('emits custom dates and refuses a reversed range', async () => {
    const w = mount(DateRangeFilter, { props: { modelValue: base } })
    await w.find('#range-from').setValue('2026-10-01')
    expect(w.emitted('update:modelValue').at(-1)).toEqual([{ ...base, from: '2026-10-01' }])
    await w.setProps({ modelValue: w.emitted('update:modelValue').at(-1)[0] }) // as v-model would
    const before = w.emitted('update:modelValue').length
    await w.find('#range-to').setValue('2026-09-01')
    expect(w.emitted('update:modelValue').length).toBe(before)
    expect(w.text()).toContain('Tanggal akhir tidak boleh sebelum tanggal awal.')
  })

  it('toggles real data only', async () => {
    const w = mount(DateRangeFilter, { props: { modelValue: base } })
    await w.find('#range-real').setValue(true)
    expect(w.emitted('update:modelValue').at(-1)).toEqual([{ ...base, realOnly: true }])
  })
})

describe('DateRangeFilter limits', () => {
  it('refuses more than 24 months and marks the changed field', async () => {
    const w = mount(DateRangeFilter, { props: { modelValue: { from: '2026-05-29', to: '2026-11-29', realOnly: false } } })
    await w.find('#range-from').setValue('2024-01-01')
    expect(w.emitted('update:modelValue')).toBeUndefined()
    expect(w.text()).toContain('Rentang tanggal maksimal 24 bulan.')
    expect(w.find('#range-from').attributes('aria-invalid')).toBe('true')
    expect(w.find('#range-to').attributes('aria-invalid')).toBeUndefined()
    expect(w.find('#range-from').element.value).toBe('2026-05-29')
  })
})
