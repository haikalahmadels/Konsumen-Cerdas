import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/adminMaster', () => ({ getMaster: vi.fn(), createMaster: vi.fn(), updateMaster: vi.fn(), deleteMaster: vi.fn() }))

import * as api from '@/api/adminMaster'
import MasterDataView from '@/views/admin/MasterDataView.vue'

const page = (rows) => ({ data: rows, meta: { current_page: 1, last_page: 1, total: rows.length } })
const mounted = []
async function mountAt(path = '/admin/data-master') {
  const router = createRouter({ history: createWebHistory(), routes: [{ path: '/admin/data-master', component: MasterDataView }] })
  router.push(path)
  await router.isReady()
  const w = mount(defineComponent({ render: () => h(RouterView) }), { global: { plugins: [router] }, attachTo: document.body })
  mounted.push(w)
  await flushPromises()
  return { w, router }
}

beforeEach(() => vi.resetAllMocks())
afterEach(() => mounted.splice(0).forEach((w) => w.unmount()))

describe('MasterDataView', () => {
  it('loads platforms by default and switches resource through the URL', async () => {
    api.getMaster.mockResolvedValue(page([{ id: 1, name: 'Marketplace', in_use: true }]))
    const { w, router } = await mountAt()
    expect(api.getMaster).toHaveBeenCalledWith('platforms')
    expect(w.text()).toContain('Marketplace')
    expect(w.text()).toContain('Dipakai')
    await w.find('#master-kind').setValue('fraud-modes')
    await flushPromises()
    expect(router.currentRoute.value.query.jenis).toBe('fraud-modes')
    expect(api.getMaster).toHaveBeenLastCalledWith('fraud-modes')
  })

  it('adds an item with a description for fraud modes', async () => {
    api.getMaster.mockResolvedValue(page([]))
    api.createMaster.mockResolvedValue({ id: 9, name: 'Arisan bodong', description: 'Uang dibawa kabur.', in_use: false })
    const { w } = await mountAt('/admin/data-master?jenis=fraud-modes')
    await w.find('#master-new-name').setValue('  Arisan bodong ')
    await w.find('#master-new-description').setValue('Uang dibawa kabur.')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(api.createMaster).toHaveBeenCalledWith('fraud-modes', { name: 'Arisan bodong', description: 'Uang dibawa kabur.' })
    expect(w.text()).toContain('Arisan bodong')
  })

  it('shows the server validation message', async () => {
    api.getMaster.mockResolvedValue(page([]))
    api.createMaster.mockRejectedValue({ status: 422, message: 'Nama ini sudah ada.', errors: { name: ['Nama ini sudah ada.'] } })
    const { w } = await mountAt()
    await w.find('#master-new-name').setValue('Marketplace')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.text()).toContain('Nama ini sudah ada.')
  })

  it('renames an item', async () => {
    api.getMaster.mockResolvedValue(page([{ id: 1, name: 'Marketplace', in_use: true }]))
    api.updateMaster.mockResolvedValue({ id: 1, name: 'Marketplace besar', in_use: true })
    const { w } = await mountAt()
    await w.find('[data-action="edit"]').trigger('click')
    await w.find('#master-edit-1').setValue('Marketplace besar')
    await w.find('[data-action="save"]').trigger('click')
    await flushPromises()
    expect(api.updateMaster).toHaveBeenCalledWith('platforms', 1, { name: 'Marketplace besar' })
    expect(w.text()).toContain('Marketplace besar')
  })

  it('deletes an unused item only after confirming, and offers no delete for items in use', async () => {
    api.getMaster.mockResolvedValue(page([{ id: 1, name: 'Marketplace', in_use: true }, { id: 2, name: 'Lama', in_use: false }]))
    api.deleteMaster.mockResolvedValue(null)
    const { w } = await mountAt()
    expect(w.findAll('[data-action="delete"]')).toHaveLength(1)
    await w.find('[data-action="delete"]').trigger('click')
    expect(api.deleteMaster).not.toHaveBeenCalled()
    await w.find('[data-action="delete-confirm"]').trigger('click')
    await flushPromises()
    expect(api.deleteMaster).toHaveBeenCalledWith('platforms', 2)
    expect(w.text()).not.toContain('Lama')
  })
})
