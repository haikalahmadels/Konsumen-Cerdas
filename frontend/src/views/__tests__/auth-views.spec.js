import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'

const replace = vi.fn()
let query = {}
vi.mock('vue-router', async (orig) => ({
  ...(await orig()),
  useRouter: () => ({ replace }),
  useRoute: () => ({ query }),
}))

import { useAuthStore } from '@/stores/auth'
import LoginView from '@/views/auth/LoginView.vue'
import RegisterView from '@/views/auth/RegisterView.vue'

const stubs = { RouterLink: RouterLinkStub }

beforeEach(() => {
  setActivePinia(createPinia())
  replace.mockReset()
  query = {}
  window.matchMedia = () => ({ matches: false, addEventListener() {}, removeEventListener() {} })
})

describe('LoginView', () => {
  it('shows inline errors and focuses the summary on 422', async () => {
    const auth = useAuthStore()
    auth.login = vi.fn().mockRejectedValue({ status: 422, message: 'Email atau password salah.', errors: { email: ['Email atau password salah.'] } })
    const w = mount(LoginView, { global: { stubs }, attachTo: document.body })
    await w.find('#login-email').setValue('rina@mail.test')
    await w.find('#login-password').setValue('salah12345')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.find('#login-email-error').text()).toBe('Email atau password salah.')
    expect(document.activeElement.getAttribute('aria-labelledby')).toBe('form-error-summary-title')
    expect(replace).not.toHaveBeenCalled()
    w.unmount()
  })

  it('goes to the safe redirect after login', async () => {
    query = { redirect: '//evil.com' }
    const auth = useAuthStore()
    auth.login = vi.fn().mockResolvedValue({ name: 'Rina' })
    const w = mount(LoginView, { global: { stubs } })
    await w.find('#login-email').setValue('rina@mail.test')
    await w.find('#login-password').setValue('rahasia123')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(auth.login).toHaveBeenCalledWith({ email: 'rina@mail.test', password: 'rahasia123' })
    expect(replace).toHaveBeenCalledWith('/akun')
  })
})

describe('RegisterView', () => {
  async function fill(w) {
    await w.find('#register-name').setValue('Rina')
    await w.find('#register-email').setValue('rina@mail.test')
    await w.find('#register-password').setValue('rahasia123')
    await w.find('#register-password-confirmation').setValue('rahasia123')
  }

  it('blocks submit until research consent is checked', async () => {
    const auth = useAuthStore()
    auth.register = vi.fn()
    const w = mount(RegisterView, { global: { stubs } })
    await fill(w)
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(auth.register).not.toHaveBeenCalled()
    expect(w.find('#register-consent-error').text()).toBe('Persetujuan penelitian wajib dicentang.')
  })

  it('sends one request while busy, even on a double click', async () => {
    const auth = useAuthStore()
    let resolve
    auth.register = vi.fn(() => new Promise((r) => (resolve = r)))
    const w = mount(RegisterView, { global: { stubs } })
    await fill(w)
    await w.find('#register-consent').setValue(true)
    await w.find('form').trigger('submit')
    await w.find('form').trigger('submit')
    expect(auth.register).toHaveBeenCalledTimes(1)
    expect(w.find('button[type="submit"]').attributes('aria-busy')).toBe('true')
    resolve({ name: 'Rina' })
    await flushPromises()
    expect(replace).toHaveBeenCalledWith('/akun')
  })
})
