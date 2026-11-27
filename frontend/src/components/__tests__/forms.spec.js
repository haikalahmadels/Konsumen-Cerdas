import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import BaseInput from '@/components/BaseInput.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import BaseCheckbox from '@/components/BaseCheckbox.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'

describe('BaseInput', () => {
  it('ties a visible label to the input', () => {
    const w = mount(BaseInput, { props: { id: 'email', label: 'Email', modelValue: '' } })
    expect(w.find('label').attributes('for')).toBe('email')
    expect(w.find('input').attributes('id')).toBe('email')
  })

  it('marks errors invalid and describes them', () => {
    const w = mount(BaseInput, { props: { id: 'email', label: 'Email', modelValue: '', hint: 'Contoh: rina@mail.com', error: 'Email wajib diisi.' } })
    const input = w.find('input')
    expect(input.attributes('aria-invalid')).toBe('true')
    const ids = input.attributes('aria-describedby').split(' ')
    expect(ids).toEqual(expect.arrayContaining(['email-error', 'email-hint']))
    expect(w.find('#email-error').text()).toBe('Email wajib diisi.')
  })

  it('emits typed values', async () => {
    const w = mount(BaseInput, { props: { id: 'name', label: 'Nama', modelValue: '' } })
    await w.find('input').setValue('Rina')
    expect(w.emitted('update:modelValue').at(-1)).toEqual(['Rina'])
  })
})

describe('PasswordInput', () => {
  it('toggles visibility with an accessible button', async () => {
    const w = mount(PasswordInput, { props: { id: 'password', label: 'Password', modelValue: '' } })
    const btn = w.find('button')
    expect(w.find('input').attributes('type')).toBe('password')
    expect(btn.attributes('aria-label')).toBe('Tampilkan password')
    expect(btn.attributes('aria-pressed')).toBe('false')
    await btn.trigger('click')
    expect(w.find('input').attributes('type')).toBe('text')
    expect(btn.attributes('aria-label')).toBe('Sembunyikan password')
    expect(btn.attributes('aria-pressed')).toBe('true')
  })
})

describe('BaseCheckbox', () => {
  it('describes its error', () => {
    const w = mount(BaseCheckbox, { props: { id: 'consent', modelValue: false, error: 'Persetujuan penelitian wajib dicentang.' }, slots: { default: 'Saya setuju' } })
    const box = w.find('input[type="checkbox"]')
    expect(box.attributes('aria-invalid')).toBe('true')
    expect(box.attributes('aria-describedby')).toBe('consent-error')
    expect(w.find('label').attributes('for')).toBe('consent')
  })
})

describe('FormErrorSummary', () => {
  it('renders nothing without errors', () => {
    const w = mount(FormErrorSummary, { props: { errors: {}, fieldIds: {} } })
    expect(w.html()).toBe('<!--v-if-->')
  })

  it('links each error to its field and can take focus', () => {
    const w = mount(FormErrorSummary, {
      props: { errors: { email: ['Email wajib diisi.', 'x'], password: ['Password wajib diisi.'] }, fieldIds: { email: 'login-email', password: 'login-password' } },
      attachTo: document.body,
    })
    const links = w.findAll('a')
    expect(links.map((a) => a.attributes('href'))).toEqual(['#login-email', '#login-password'])
    expect(links[0].text()).toBe('Email wajib diisi.')
    w.vm.focus()
    expect(document.activeElement).toBe(w.element)
    w.unmount()
  })
})
