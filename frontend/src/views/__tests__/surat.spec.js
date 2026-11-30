import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createRouter, createWebHistory } from 'vue-router'

vi.mock('@/api/complaints', () => ({
  getTemplates: vi.fn(),
  previewLetter: vi.fn(),
  downloadLetterPdf: vi.fn(),
  getDraft: vi.fn(),
  createDraft: vi.fn(),
  updateDraft: vi.fn(),
}))

import * as api from '@/api/complaints'
import { useAuthStore } from '@/stores/auth'
import SuratView from '@/views/surat/SuratView.vue'
import { fieldFor } from '@/composables/placeholderFields'

const templates = [
  { id: 1, name: 'Barang tidak dikirim', target: 'penjual', legal_basis: 'UU No. 8 Tahun 1999 Pasal 4', placeholders: ['nama_toko', 'nomor_pesanan', 'nominal', 'kronologi', 'nama_pengirim', 'kolom_khusus'] },
  { id: 2, name: 'Ke BPSK', target: 'lembaga', legal_basis: 'UU No. 8 Tahun 1999 Pasal 45', placeholders: ['kota_bpsk', 'nama_pengirim'] },
]
const letter = { subject: 'Komplain Pesanan A1', body: 'Kepada Yth.\nToko A', disclaimer: 'Surat ini adalah template bantu, bukan nasihat hukum.', missing_placeholders: ['kronologi', 'nama_pengirim'] }

let pinia
const mounted = []
async function mountAt(query = {}) {
  const router = createRouter({
    history: createWebHistory(),
    routes: [
      { path: '/surat-komplain', component: SuratView },
      { path: '/lain', component: { render: () => null } },
    ],
  })
  router.replace({ path: '/surat-komplain', query })
  await router.isReady()
  const wrapper = mount({ template: '<RouterView />' }, { global: { plugins: [router, pinia] }, attachTo: document.body })
  mounted.push(wrapper)
  await flushPromises()
  return { wrapper, router }
}

const radio = (wrapper, text) => wrapper.findAll('[role="radio"]').find((r) => r.text().includes(text))

async function chooseTemplate(wrapper, router) {
  await radio(wrapper, 'Penjual').trigger('click')
  await radio(wrapper, 'Barang tidak dikirim').trigger('click')
  await wrapper.find('form').trigger('submit')
  await flushPromises()
  expect(router.currentRoute.value.query.langkah).toBe('2')
}

beforeEach(() => {
  window.history.replaceState(null, '', '/')
  vi.resetAllMocks()
  pinia = createPinia()
  setActivePinia(pinia)
  window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} })
  api.getTemplates.mockResolvedValue(templates)
  api.previewLetter.mockResolvedValue(letter)
})

afterEach(() => {
  // a live view from an earlier test would fire its pending preview timer into this test's mock
  mounted.splice(0).forEach((w) => w.unmount())
  vi.restoreAllMocks()
  vi.useRealTimers()
  document.body.innerHTML = ''
})

describe('placeholderFields', () => {
  it('knows the standard fields and gives unknown ones a readable label on step 4', () => {
    expect(fieldFor('kronologi')).toMatchObject({ label: 'Kronologi kejadian', step: 3, type: 'textarea' })
    expect(fieldFor('kolom_khusus')).toEqual({ label: 'Kolom khusus', step: 4, type: 'text', hint: '' })
  })
})

describe('SuratView', () => {
  it('chooses a target then a template and moves to step 2 in the URL', async () => {
    const { wrapper, router } = await mountAt()
    await radio(wrapper, 'Penjual').trigger('click')
    expect(radio(wrapper, 'Ke BPSK')).toBeUndefined() // only the chosen target's templates
    await chooseTemplate(wrapper, router)
    expect(wrapper.text()).toContain('Langkah 2 dari 4')
  })

  it('starts at step 1 when opened deep in the flow without a template, and does not skip step 2', async () => {
    const { wrapper, router } = await mountAt({ langkah: 3 })
    expect(router.currentRoute.value.query.langkah).toBeUndefined()
    await chooseTemplate(wrapper, router)
  })

  it('keeps only digits in the transaction value', async () => {
    const { wrapper, router } = await mountAt()
    await chooseTemplate(wrapper, router)
    const input = wrapper.find('#surat-nominal')
    await input.setValue('Rp 350.000,- ')
    expect(input.element.value).toBe('350000')
    await input.setValue('Contoh Isian')
    expect(input.element.value).toBe('')
  })

  it('renders only the template fields of each step, unknown ones on step 4', async () => {
    const { wrapper, router } = await mountAt()
    await chooseTemplate(wrapper, router)
    expect(wrapper.find('#surat-nama_toko').exists()).toBe(true)
    expect(wrapper.find('#surat-nomor_pesanan').exists()).toBe(true)
    expect(wrapper.find('#surat-platform').exists()).toBe(false) // not in this template
    await router.push({ query: { langkah: 4 } })
    await flushPromises()
    expect(wrapper.find('label[for="surat-kolom_khusus"]').text()).toBe('Kolom khusus')
    expect(wrapper.find('#surat-nama_pengirim').exists()).toBe(true)
  })

  it('debounces the preview into one call and shows the missing count', async () => {
    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] }) // flushPromises keeps the real setImmediate
    const { wrapper, router } = await mountAt()
    await chooseTemplate(wrapper, router)
    vi.advanceTimersByTime(500)
    await flushPromises()
    api.previewLetter.mockClear()
    const input = wrapper.find('#surat-nama_toko')
    for (const v of ['T', 'To', 'Toko A']) {
      await input.setValue(v)
      vi.advanceTimersByTime(100)
    }
    expect(api.previewLetter).not.toHaveBeenCalled()
    vi.advanceTimersByTime(400)
    await flushPromises()
    expect(api.previewLetter).toHaveBeenCalledTimes(1)
    expect(api.previewLetter).toHaveBeenCalledWith({ complaint_template_id: 1, form_data: expect.objectContaining({ nama_toko: 'Toko A' }) })
    // only this template's fields are sent
    expect(Object.keys(api.previewLetter.mock.calls[0][0].form_data).sort()).toEqual([...templates[0].placeholders].sort())
    expect(wrapper.find('[role="status"]').text()).toContain('2 isian belum diisi')
  })

  it('copies subject, body and disclaimer', async () => {
    const writeText = vi.fn().mockResolvedValue()
    Object.defineProperty(navigator, 'clipboard', { value: { writeText }, configurable: true })
    const { wrapper, router } = await mountAt()
    await chooseTemplate(wrapper, router)
    await new Promise((r) => setTimeout(r, 450))
    await flushPromises()
    await wrapper.find('[data-action="copy"]').trigger('click')
    await flushPromises()
    expect(writeText).toHaveBeenCalledWith(`Perihal: ${letter.subject}\n\n${letter.body}\n\n${letter.disclaimer}`)
  })

  it('asks a guest to sign in before saving a draft', async () => {
    const { wrapper, router } = await mountAt()
    await chooseTemplate(wrapper, router)
    expect(wrapper.text()).toContain('Masuk untuk menyimpan draf')
    expect(wrapper.find('[data-action="save"]').exists()).toBe(false)
  })

  it('loads a draft into the form and saves changes back to it', async () => {
    useAuthStore().user = { id: 1, name: 'Rina', role: 'user' }
    api.getDraft.mockResolvedValue({ id: 9, title: 'Draf earbuds', complaint_template: templates[0], template_active: false, form_data: { nama_toko: 'Toko Lama' } })
    api.updateDraft.mockResolvedValue({ id: 9, title: 'Draf earbuds' })
    const { wrapper } = await mountAt({ draf: 9, langkah: 2 })
    expect(api.getDraft).toHaveBeenCalledWith('9')
    expect(wrapper.find('#surat-nama_toko').element.value).toBe('Toko Lama')
    expect(wrapper.text()).toContain('Template ini sudah tidak aktif')
    await wrapper.find('#surat-nama_toko').setValue('Toko Baru')
    await wrapper.find('[data-action="save"]').trigger('click')
    await wrapper.find('[data-action="save-confirm"]').trigger('click')
    await flushPromises()
    expect(api.updateDraft).toHaveBeenCalledWith(9, { title: 'Draf earbuds', complaint_template_id: 1, form_data: expect.objectContaining({ nama_toko: 'Toko Baru' }) })
  })

  it('lets a clean form leave without asking', async () => {
    const confirm = vi.spyOn(window, 'confirm').mockReturnValue(false)
    const { wrapper, router } = await mountAt()
    await chooseTemplate(wrapper, router)
    await router.push('/lain')
    expect(confirm).not.toHaveBeenCalled()
    expect(router.currentRoute.value.path).toBe('/lain')
  })

  it('blocks leaving when the form is dirty and the user cancels', async () => {
    const confirm = vi.spyOn(window, 'confirm').mockReturnValue(false)
    const { wrapper, router } = await mountAt()
    await chooseTemplate(wrapper, router)
    await wrapper.find('#surat-nama_toko').setValue('Toko A')
    await router.push('/lain')
    expect(confirm).toHaveBeenCalledTimes(1)
    expect(router.currentRoute.value.path).toBe('/surat-komplain')
    const ev = new Event('beforeunload', { cancelable: true })
    window.dispatchEvent(ev)
    expect(ev.defaultPrevented).toBe(true)
  })
})
