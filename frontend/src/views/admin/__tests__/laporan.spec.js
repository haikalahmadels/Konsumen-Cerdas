import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/reports', async (original) => ({ ...(await original()), getAdminReports: vi.fn(), moderateReport: vi.fn() }))

import * as api from '@/api/reports'
import LaporanAdminView from '@/views/admin/LaporanAdminView.vue'

const report = (over = {}) => ({
  id: 7, user: { id: 3, name: 'Rina' }, platform: { name: 'Marketplace' }, product_category: { name: 'Fashion' }, fraud_mode: { name: 'Barang tidak dikirim' },
  store_name: 'Toko Rahasia', chronology: 'Sudah bayar, barang tidak dikirim sampai sekarang.', loss_amount: 350000, status: 'pending',
  admin_note: null, reviewed_by: null, reviewed_at: null, is_seed: false, created_at: '2026-11-28T10:00:00+07:00', ...over,
})
const page = (rows) => ({ data: rows, meta: { current_page: 1, last_page: 1, total: rows.length } })

const mounted = []
async function mountView() {
  const router = createRouter({ history: createWebHistory(), routes: [{ path: '/admin/laporan', component: LaporanAdminView }] })
  router.push('/admin/laporan')
  await router.isReady()
  const w = mount(defineComponent({ render: () => h(RouterView) }), { global: { plugins: [router] }, attachTo: document.body })
  mounted.push(w)
  await flushPromises()
  return w
}

beforeEach(() => vi.resetAllMocks())
afterEach(() => mounted.splice(0).forEach((w) => w.unmount()))

describe('LaporanAdminView', () => {
  it('loads the pending queue and shows the admin-only details', async () => {
    api.getAdminReports.mockResolvedValue(page([report()]))
    const w = await mountView()
    expect(api.getAdminReports).toHaveBeenCalledWith(expect.objectContaining({ status: 'pending' }))
    expect(w.text()).toContain('Toko Rahasia')
    expect(w.text()).toContain('Rina')
    expect(w.text()).toContain('Rp350.000')
  })

  it('switches the status filter', async () => {
    api.getAdminReports.mockResolvedValue(page([]))
    const w = await mountView()
    await w.find('#laporan-status').setValue('approved')
    await flushPromises()
    expect(api.getAdminReports).toHaveBeenLastCalledWith(expect.objectContaining({ status: 'approved' }))
  })

  it('needs a note to reject', async () => {
    api.getAdminReports.mockResolvedValue(page([report()]))
    const w = await mountView()
    await w.find('[data-action="reject"]').trigger('click')
    await w.find('[data-action="reject-confirm"]').trigger('click')
    await flushPromises()
    expect(api.moderateReport).not.toHaveBeenCalled()
    expect(w.text()).toContain('Tulis alasan penolakan')
    await w.find('#laporan-note-7').setValue('Kronologi kurang jelas.')
    api.moderateReport.mockResolvedValue(report({ status: 'rejected' }))
    await w.find('[data-action="reject-confirm"]').trigger('click')
    await flushPromises()
    expect(api.moderateReport).toHaveBeenCalledWith(7, { status: 'rejected', admin_note: 'Kronologi kurang jelas.' })
    expect(w.text()).not.toContain('Toko Rahasia')
  })

  it('approves and removes the row from the pending list', async () => {
    api.getAdminReports.mockResolvedValue(page([report()]))
    api.moderateReport.mockResolvedValue(report({ status: 'approved' }))
    const w = await mountView()
    await w.find('[data-action="approve"]').trigger('click')
    await flushPromises()
    expect(api.moderateReport).toHaveBeenCalledWith(7, { status: 'approved', admin_note: null })
    expect(w.text()).not.toContain('Toko Rahasia')
  })
})
