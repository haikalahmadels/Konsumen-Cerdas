import { mount, RouterLinkStub } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import EvaluationChecklist from '@/components/EvaluationChecklist.vue'

const base = {
  pretest_done: true,
  modules_completed: 2,
  modules_required: 3,
  simulation_done: null,
  assessments_count: 1,
  posttest_unlocked: false,
  posttest_done: false,
  sus_done: false,
  next_step: 'Selesaikan 1 modul edukasi lagi untuk membuka post-test.',
}

const mountWith = (progress) => mount(EvaluationChecklist, { props: { progress }, global: { stubs: { RouterLink: RouterLinkStub } } })

describe('EvaluationChecklist', () => {
  it('marks steps with text, not colour alone, and shows the next step', () => {
    const w = mountWith(base)
    const items = w.findAll('li')
    expect(items.map((li) => li.attributes('data-state'))).toEqual(['done', 'current', 'done', 'locked', 'locked'])
    expect(items[0].text()).toContain('Selesai')
    expect(items[1].text()).toContain('2 dari 3')
    expect(w.text()).toContain(base.next_step)
    expect(w.findAllComponents(RouterLinkStub).at(-1).props('to')).toBe('/edukasi')
  })

  it('links the steps that can be done now and says why the others wait', () => {
    const w = mountWith({ ...base, pretest_done: false, modules_completed: 2, assessments_count: 0 })
    const items = w.findAll('li')
    expect(items[0].findComponent(RouterLinkStub).props('to')).toBe('/tes/pre')
    expect(items[1].findComponent(RouterLinkStub).exists()).toBe(false)
    expect(items[1].text()).toContain('2 dari 3')
    expect(items[1].text()).toContain('Terbuka setelah pre-test')
    expect(items[3].text()).toContain('Terbuka setelah langkah sebelumnya')
    expect(w.text()).not.toContain('Terkunci')
  })

  it('shows the simulation step once F5 reports it', () => {
    const w = mountWith({ ...base, simulation_done: false })
    expect(w.findAll('li')).toHaveLength(6)
    expect(w.text()).toContain('Simulasi ulasan')
  })
})
