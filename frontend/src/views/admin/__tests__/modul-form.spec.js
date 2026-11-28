import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('@/api/adminModules', () => ({ getAdminModules: vi.fn(), createModule: vi.fn(), updateModule: vi.fn(), deleteModule: vi.fn() }))
vi.mock('vue-router', async (orig) => ({ ...(await orig()), useRoute: () => ({ params: {} }), useRouter: () => ({ replace: vi.fn(), push: vi.fn() }) }))

import { createModule } from '@/api/adminModules'
import ModulFormView from '@/views/admin/ModulFormView.vue'

const mountForm = async () => {
  const w = mount(ModulFormView, { attachTo: document.body, global: { stubs: { RouterLink: RouterLinkStub } } })
  await flushPromises()
  return w
}

beforeEach(() => {
  vi.resetAllMocks()
  window.matchMedia = () => ({ matches: true, addEventListener() {}, removeEventListener() {} })
})

describe('ModulFormView', () => {
  it('fills the slug from the title until the slug is edited by hand', async () => {
    const w = await mountForm()
    await w.find('#modul-title').setValue('Hak Konsumen Dasar!')
    expect(w.find('#modul-slug').element.value).toBe('hak-konsumen-dasar')

    await w.find('#modul-slug').setValue('hak-dasar')
    await w.find('#modul-title').setValue('Judul Lain')
    expect(w.find('#modul-slug').element.value).toBe('hak-dasar')
    w.unmount()
  })

  it('counts summary characters', async () => {
    const w = await mountForm()
    await w.find('#modul-summary').setValue('Ringkasan 12')
    expect(w.text()).toContain('12/255')
    w.unmount()
  })

  it('previews sanitised markdown', async () => {
    const w = await mountForm()
    await w.find('#modul-content').setValue('## Halo\n\n<script>alert(1)</script>')
    await w.findAll('button').find((b) => b.text() === 'Pratinjau').trigger('click')
    expect(w.find('.prose-kc h2').text()).toBe('Halo')
    expect(w.find('.prose-kc script').exists()).toBe(false)
    w.unmount()
  })

  it('shows server field errors under the field', async () => {
    createModule.mockRejectedValue({
      status: 422,
      message: 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.',
      errors: { slug: ['Slug hanya boleh huruf kecil, angka, dan tanda hubung.'] },
    })
    const w = await mountForm()
    await w.find('#modul-title').setValue('Judul')
    await w.find('#modul-summary').setValue('Ringkas')
    await w.find('#modul-content').setValue('Isi')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.find('#modul-slug-error').text()).toBe('Slug hanya boleh huruf kecil, angka, dan tanda hubung.')
    w.unmount()
  })
})
