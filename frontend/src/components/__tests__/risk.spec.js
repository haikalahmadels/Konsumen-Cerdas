import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import RiskBadge from '@/components/RiskBadge.vue'
import RiskGauge from '@/components/RiskGauge.vue'
import ReasonItem from '@/components/ReasonItem.vue'

// hoisted so useReducedMotion sees reduced motion when it is first imported
vi.hoisted(() => {
  window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} })
})

describe('RiskGauge', () => {
  it('colors by the API level, not the score (override case 35 → tinggi)', () => {
    const w = mount(RiskGauge, { props: { score: 35, level: 'tinggi' } })
    expect(w.find('[role="img"]').attributes('aria-label')).toBe('Skor risiko 35 dari 100, kategori Tinggi')
    expect(w.find('[data-arc]').attributes('stroke')).toBe('var(--risk-high-shape)')
  })

  it('announces the result and emits done (reduced motion: immediately)', async () => {
    const w = mount(RiskGauge, { props: { score: 20, level: 'rendah' } })
    await w.vm.$nextTick()
    expect(w.emitted('done')).toHaveLength(1)
    expect(w.find('[aria-live="polite"]').text()).toContain('Risiko Rendah')
  })
})

describe('RiskBadge', () => {
  it('shows the label for sedang', () => {
    expect(mount(RiskBadge, { props: { level: 'sedang' } }).text()).toContain('Risiko Sedang')
  })
})

describe('ReasonItem', () => {
  it('renders title and text for a warning', () => {
    const w = mount(ReasonItem, { props: { variant: 'warning', title: 'Transfer ke rekening pribadi', text: 'Tidak dilindungi.' } })
    expect(w.text()).toContain('Transfer ke rekening pribadi')
    expect(w.attributes('data-variant')).toBe('warning')
  })
})

describe('unexpected level from the API', () => {
  it('RiskGauge falls back to the score band instead of crashing', () => {
    const w = mount(RiskGauge, { props: { score: 72, level: 'TINGGI' } })
    expect(w.find('[role="img"]').attributes('aria-label')).toBe('Skor risiko 72 dari 100, kategori Tinggi')
  })

  it('RiskBadge falls back to the score band when given one', () => {
    expect(mount(RiskBadge, { props: { level: null, score: 10 } }).text()).toContain('Risiko Rendah')
  })
})
