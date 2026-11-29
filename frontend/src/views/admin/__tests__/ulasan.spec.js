import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/adminReviews', () => ({ getAdminReviews: vi.fn(), createReview: vi.fn(), updateReview: vi.fn(), deleteReview: vi.fn() }))
vi.mock('@/api/adminModules', () => ({ getAdminModules: vi.fn() }))

import * as api from '@/api/adminReviews'
import { getAdminModules } from '@/api/adminModules'
import UlasanAdminView from '@/views/admin/UlasanAdminView.vue'
import UlasanFormView from '@/views/admin/UlasanFormView.vue'

const FLAGS = [{ tag: 'pujian_generik', label: 'Pujian umum tanpa isi' }, { tag: 'akun_baru', label: 'Akun pengulas baru tanpa riwayat' }]
const row = (over = {}) => ({
  id: 3, reviewer_name: 'nadia', product_name: 'Rice Cooker Mini', rating: 5, review_text: 'Barang sampai, mantap.', posted_label: '2 hari lalu',
  is_fake: true, red_flags: ['pujian_generik'], explanation: 'Penjelasan.', edu_module_id: 1, is_active: true, in_use: false, ...over,
})
const page = (rows) => ({ data: rows, meta: { current_page: 1, last_page: 1, total: rows.length, red_flag_options: FLAGS } })

async function mountAt(path) {
  const router = createRouter({
    history: createWebHistory(),
    routes: [
      { path: '/admin/ulasan', component: UlasanAdminView },
      { path: '/admin/ulasan/baru', component: UlasanFormView },
      { path: '/admin/ulasan/:id', component: UlasanFormView },
    ],
  })
  router.push(path)
  await router.isReady()
  const w = mount(defineComponent({ render: () => h(RouterView) }), { global: { plugins: [router] } })
  await flushPromises()
  return { w, router }
}

beforeEach(() => {
  vi.resetAllMocks()
  getAdminModules.mockResolvedValue({ data: [{ id: 1, title: 'Cara Mengenali Ulasan Palsu' }], meta: {} })
})

describe('UlasanAdminView', () => {
  it('lists cases with their key and an in-use badge, and filters by kind', async () => {
    api.getAdminReviews.mockResolvedValue(page([row({ in_use: true }), row({ id: 4, is_fake: false, red_flags: null })]))
    const { w } = await mountAt('/admin/ulasan')
    expect(w.text()).toContain('Palsu')
    expect(w.text()).toContain('Asli')
    expect(w.text()).toContain('Sudah dijawab')
    await w.find('#ulasan-kind').setValue('1')
    await flushPromises()
    expect(api.getAdminReviews).toHaveBeenLastCalledWith(expect.objectContaining({ is_fake: '1' }))
  })
})

describe('UlasanFormView', () => {
  it('needs a red flag for a fake review and a rating of 1–5', async () => {
    api.getAdminReviews.mockResolvedValue(page([]))
    const { w } = await mountAt('/admin/ulasan/baru')
    await w.find('#ulasan-reviewer').setValue('tika')
    await w.find('#ulasan-product').setValue('Payung Lipat')
    await w.find('#ulasan-text').setValue('Ringan dan muat di tas.')
    await w.find('#ulasan-explanation').setValue('Penjelasan.')
    await w.find('#ulasan-rating').setValue('9')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(api.createReview).not.toHaveBeenCalled()
    expect(w.text()).toContain('Rating harus 1 sampai 5.')
    expect(w.text()).toContain('Ulasan palsu butuh minimal satu red flag.')

    await w.find('#ulasan-rating').setValue('4')
    await w.find('#ulasan-flag-pujian_generik').setValue(true)
    api.createReview.mockResolvedValue(row())
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(api.createReview).toHaveBeenCalledWith(expect.objectContaining({ rating: 4, is_fake: true, red_flags: ['pujian_generik'] }))
  })

  it('only allows active and explanation on an answered case, with the reason', async () => {
    api.getAdminReviews.mockResolvedValue(page([row({ in_use: true })]))
    const { w } = await mountAt('/admin/ulasan/3')
    expect(w.text()).toContain('Ulasan ini sudah dijawab peserta')
    expect(w.find('#ulasan-text').attributes('disabled')).toBeDefined()
    expect(w.find('#ulasan-explanation').attributes('disabled')).toBeUndefined()
    expect(w.text()).not.toContain('Hapus')
  })
})
