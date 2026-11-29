import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, h } from 'vue'
import { createRouter, createWebHistory, RouterView } from 'vue-router'

vi.mock('@/api/complaints', () => ({
  getDrafts: vi.fn(),
  deleteDraft: vi.fn(),
  getAdminTemplates: vi.fn(),
  createAdminTemplate: vi.fn(),
  updateAdminTemplate: vi.fn(),
  deleteAdminTemplate: vi.fn(),
}))

import * as api from '@/api/complaints'
import DraftSuratView from '@/views/akun/DraftSuratView.vue'
import TemplateAdminView from '@/views/admin/TemplateAdminView.vue'
import TemplateFormView from '@/views/admin/TemplateFormView.vue'
import { detectPlaceholders } from '@/composables/placeholderFields'

const draft = (over = {}) => ({
  id: 5, title: 'Komplain earbuds', complaint_template: { id: 1, name: 'Barang tidak dikirim' }, template_active: true, form_data: {},
  created_at: '2026-11-27T11:20:00+07:00', updated_at: '2026-11-28T09:00:00+07:00', ...over,
})
const tpl = (over = {}) => ({ id: 2, name: 'Ke BPSK', target: 'lembaga', body: 'Kepada {{kota_bpsk}}', legal_basis: 'UU No. 8 Tahun 1999', is_active: true, placeholders: ['kota_bpsk'], ...over })
const page = (rows) => ({ data: rows, meta: { current_page: 1, last_page: 1, total: rows.length } })

async function mountAt(path) {
  const router = createRouter({
    history: createWebHistory(),
    routes: [
      { path: '/akun/draf-surat', component: DraftSuratView },
      { path: '/surat-komplain', component: { render: () => null } },
      { path: '/admin/template-surat', component: TemplateAdminView },
      { path: '/admin/template-surat/baru', component: TemplateFormView },
      { path: '/admin/template-surat/:id', component: TemplateFormView },
    ],
  })
  router.push(path)
  await router.isReady()
  const w = mount(defineComponent({ render: () => h(RouterView) }), { global: { plugins: [router] }, attachTo: document.body })
  await flushPromises()
  return { w, router }
}

beforeEach(() => vi.resetAllMocks())

describe('detectPlaceholders', () => {
  it('mirrors the server rule', () => {
    expect(detectPlaceholders('{{a_b}} {{ a_b }} {{Nama}} {{x-y}} {{c}}')).toEqual({ valid: ['a_b', 'c'], invalid: ['Nama', 'x-y'] })
  })
})

describe('DraftSuratView', () => {
  it('lists drafts with a link to open them', async () => {
    api.getDrafts.mockResolvedValue(page([draft(), draft({ id: 6, title: 'Lama', template_active: false })]))
    const { w } = await mountAt('/akun/draf-surat')
    expect(w.text()).toContain('Komplain earbuds')
    expect(w.text()).toContain('Template tidak aktif')
    expect(w.find('a[href="/surat-komplain?draf=5"]').exists()).toBe(true)
  })

  it('deletes only after confirming', async () => {
    api.getDrafts.mockResolvedValue(page([draft()]))
    api.deleteDraft.mockResolvedValue(null)
    const { w } = await mountAt('/akun/draf-surat')
    await w.find('[data-action="delete"]').trigger('click')
    expect(api.deleteDraft).not.toHaveBeenCalled()
    await w.find('[data-action="delete-confirm"]').trigger('click')
    await flushPromises()
    expect(api.deleteDraft).toHaveBeenCalledWith(5)
    expect(w.text()).not.toContain('Komplain earbuds')
  })

  it('shows an empty state', async () => {
    api.getDrafts.mockResolvedValue(page([]))
    const { w } = await mountAt('/akun/draf-surat')
    expect(w.text()).toContain('Belum ada draf surat')
  })
})

describe('Template admin', () => {
  it('lists templates with target and status', async () => {
    api.getAdminTemplates.mockResolvedValue(page([tpl({ is_active: false })]))
    const { w } = await mountAt('/admin/template-surat')
    expect(w.text()).toContain('Ke BPSK')
    expect(w.text()).toContain('Lembaga')
    expect(w.text()).toContain('Nonaktif')
  })

  it('shows detected placeholders live and blocks a body without any', async () => {
    const { w } = await mountAt('/admin/template-surat/baru')
    await w.find('#template-name').setValue('Baru')
    await w.find('#template-body').setValue('Tanpa isian')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(api.createAdminTemplate).not.toHaveBeenCalled()
    expect(w.text()).toContain('Isi surat butuh minimal satu isian')
    await w.find('#template-body').setValue('Kepada {{nama_toko}} dari {{Nama}}')
    expect(w.find('[data-detected]').text()).toContain('nama_toko')
    expect(w.text()).toContain('{{Nama}}')
  })

  it('edits an existing template', async () => {
    api.getAdminTemplates.mockResolvedValue(page([tpl()]))
    api.updateAdminTemplate.mockResolvedValue(tpl())
    const { w, router } = await mountAt('/admin/template-surat/2')
    expect(w.find('#template-body').element.value).toBe('Kepada {{kota_bpsk}}')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(api.updateAdminTemplate).toHaveBeenCalledWith('2', { name: 'Ke BPSK', target: 'lembaga', body: 'Kepada {{kota_bpsk}}', legal_basis: 'UU No. 8 Tahun 1999', is_active: true })
    expect(router.currentRoute.value.path).toBe('/admin/template-surat')
  })
})
