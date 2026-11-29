import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/reports', async (original) => ({ ...(await original()), getFraudModes: vi.fn(), createReport: vi.fn(), getMyReports: vi.fn() }))
vi.mock('@/api/riskScorer', () => ({ getPlatforms: vi.fn(), getCategories: vi.fn() }))

import * as api from '@/api/reports'
import { getCategories, getPlatforms } from '@/api/riskScorer'
import LaporView from '@/views/lapor/LaporView.vue'
import LaporanSayaView from '@/views/akun/LaporanSayaView.vue'

const mounted = []
async function mountAt(path) {
  const router = createRouter({
    history: createWebHistory(),
    routes: [
      { path: '/lapor', component: LaporView },
      { path: '/akun/laporan', component: LaporanSayaView },
    ],
  })
  router.push(path)
  await router.isReady()
  const w = mount(defineComponent({ render: () => h(RouterView) }), { global: { plugins: [router] }, attachTo: document.body })
  mounted.push(w)
  await flushPromises()
  return { w, router }
}

const radio = (w, text) => w.findAll('[role="radio"]').find((r) => r.text().includes(text))
const CHRONO = 'Penjual meminta transfer langsung lalu menghilang setelah dibayar.'

async function fill(w, { chronology = CHRONO, loss = '' } = {}) {
  await radio(w, 'Marketplace').trigger('click')
  await radio(w, 'Fashion').trigger('click')
  await radio(w, 'Barang tidak dikirim').trigger('click')
  await w.find('#lapor-chronology').setValue(chronology)
  if (loss) await w.find('#lapor-loss').setValue(loss)
}

beforeEach(() => {
  vi.resetAllMocks()
  getPlatforms.mockResolvedValue([{ id: 1, name: 'Marketplace' }])
  getCategories.mockResolvedValue([{ id: 2, name: 'Fashion' }])
  api.getFraudModes.mockResolvedValue([{ id: 3, name: 'Barang tidak dikirim', description: 'Sudah bayar, barang tidak dikirim.' }])
})

afterEach(() => mounted.splice(0).forEach((w) => w.unmount()))

describe('LaporView', () => {
  it('blocks submit without choices or with a short chronology (trimmed)', async () => {
    const { w } = await mountAt('/lapor')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(api.createReport).not.toHaveBeenCalled()
    expect(w.text()).toContain('Pilih platform')
    await fill(w, { chronology: `   ${'a'.repeat(20)}      ` })
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(api.createReport).not.toHaveBeenCalled()
    expect(w.text()).toContain('Kronologi minimal 30 karakter')
  })

  it('shows the chronology counter and the mode description', async () => {
    const { w } = await mountAt('/lapor')
    await fill(w)
    expect(w.text()).toContain(`${CHRONO.length}/1.000`)
    expect(w.text()).toContain('Sudah bayar, barang tidak dikirim.')
  })

  it('sends a numeric loss, omits empty optional fields, then shows the pending note', async () => {
    api.createReport.mockResolvedValue({ id: 9, status: 'pending', message: 'Terima kasih. Laporan Anda akan ditinjau admin sebelum masuk statistik.' })
    const { w } = await mountAt('/lapor')
    await fill(w, { loss: 'Rp 350.000' })
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(api.createReport).toHaveBeenCalledWith({
      platform_id: 1, product_category_id: 2, fraud_mode_id: 3, chronology: CHRONO, loss_amount: 350000, store_name: null,
    })
    expect(w.text()).toContain('akan ditinjau admin')
    expect(w.find('a[href="/akun/laporan"]').exists()).toBe(true)
  })

  it('reads an Indonesian decimal comma as the end of the rupiah amount', async () => {
    api.createReport.mockResolvedValue({ id: 9, status: 'pending', message: 'ok' })
    const { w } = await mountAt('/lapor')
    await fill(w, { loss: '350.000,00' })
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(api.createReport).toHaveBeenCalledWith(expect.objectContaining({ loss_amount: 350000 }))
  })

  it('shows the daily-limit message from the server', async () => {
    api.createReport.mockRejectedValue({ status: 429, message: 'Batas 5 laporan per hari tercapai. Coba lagi besok.', errors: {} })
    const { w } = await mountAt('/lapor')
    await fill(w)
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.find('[role="alert"]').text()).toContain('Batas 5 laporan per hari tercapai')
  })
})

describe('LaporanSayaView', () => {
  it('lists my reports with status text and the admin note', async () => {
    api.getMyReports.mockResolvedValue({
      data: [
        { id: 2, platform: { name: 'Marketplace' }, product_category: { name: 'Fashion' }, fraud_mode: { name: 'Barang palsu/KW' }, store_name: 'Toko A', chronology: CHRONO, loss_amount: null, status: 'rejected', admin_note: 'Kronologi kurang jelas.', created_at: '2026-11-28T10:00:00+07:00' },
        { id: 1, platform: { name: 'Marketplace' }, product_category: { name: 'Fashion' }, fraud_mode: { name: 'Barang tidak dikirim' }, store_name: null, chronology: CHRONO, loss_amount: 350000, status: 'pending', admin_note: null, created_at: '2026-11-27T10:00:00+07:00' },
      ],
      meta: { current_page: 1, last_page: 1, total: 2 },
    })
    const { w } = await mountAt('/akun/laporan')
    expect(w.text()).toContain('Ditolak')
    expect(w.text()).toContain('Kronologi kurang jelas.')
    expect(w.text()).toContain('Menunggu')
    expect(w.text()).toContain('Rp350.000')
  })

  it('shows an empty state with a link to report', async () => {
    api.getMyReports.mockResolvedValue({ data: [], meta: { current_page: 1, last_page: 1, total: 0 } })
    const { w } = await mountAt('/akun/laporan')
    expect(w.text()).toContain('Belum ada laporan')
    expect(w.find('a[href="/lapor"]').exists()).toBe(true)
  })
})
