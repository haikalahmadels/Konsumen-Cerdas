import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('@/api/auth', () => ({
  register: vi.fn(),
  login: vi.fn(),
  logout: vi.fn(),
  me: vi.fn(),
}))

import * as api from '@/api/auth'
import { useAuthStore } from '@/stores/auth'

const rina = { id: 12, name: 'Rina', email: 'rina@mail.test', role: 'user', research_consent: true }

beforeEach(() => {
  setActivePinia(createPinia())
  localStorage.clear()
  vi.clearAllMocks()
})

describe('useAuthStore', () => {
  it('login stores the token and sets the role', async () => {
    api.login.mockResolvedValue({ user: { ...rina, role: 'admin' }, token: '12|abc' })
    const auth = useAuthStore()
    await auth.login({ email: 'rina@mail.test', password: 'rahasia123' })
    expect(localStorage.getItem('kc-token')).toBe('12|abc')
    expect(auth.role).toBe('admin')
    expect(auth.isAdmin).toBe(true)
  })

  it('init clears a stale token when /auth/me answers 401', async () => {
    localStorage.setItem('kc-token', 'old')
    api.me.mockRejectedValue({ status: 401, message: 'Sesi berakhir.', errors: {} })
    const auth = useAuthStore()
    await auth.init()
    expect(localStorage.getItem('kc-token')).toBeNull()
    expect(auth.role).toBe('guest')
    expect(auth.ready).toBe(true)
  })

  it('init without a token skips the API', async () => {
    const auth = useAuthStore()
    await auth.init()
    expect(api.me).not.toHaveBeenCalled()
    expect(auth.ready).toBe(true)
    expect(auth.isAuthenticated).toBe(false)
  })

  it('init keeps the token when the server is unreachable', async () => {
    localStorage.setItem('kc-token', 'still-good')
    api.me.mockRejectedValue({ status: 0, message: 'offline', errors: {} })
    const auth = useAuthStore()
    await auth.init()
    expect(localStorage.getItem('kc-token')).toBe('still-good')
    expect(auth.ready).toBe(true)
  })

  it('logout clears state even if the API call fails', async () => {
    api.login.mockResolvedValue({ user: rina, token: 't' })
    api.logout.mockRejectedValue({ status: 500 })
    const auth = useAuthStore()
    await auth.login({ email: 'rina@mail.test', password: 'x' })
    await auth.logout()
    expect(auth.user).toBeNull()
    expect(localStorage.getItem('kc-token')).toBeNull()
  })
})

describe('session expiry', () => {
  it('expire() drops the user and token without calling the API', async () => {
    api.login.mockResolvedValue({ user: rina, token: 't' })
    const auth = useAuthStore()
    await auth.login({ email: 'rina@mail.test', password: 'x' })
    auth.expire()
    expect(auth.role).toBe('guest')
    expect(localStorage.getItem('kc-token')).toBeNull()
    expect(api.logout).not.toHaveBeenCalled()
  })
})

describe('shared-device privacy', () => {
  it('logout and expiry wipe the half-filled Cek Toko draft', async () => {
    const { useCekTokoDraft } = await import('@/composables/useCekTokoDraft')
    const { draft } = useCekTokoDraft()
    api.login.mockResolvedValue({ user: rina, token: 't' })
    api.logout.mockResolvedValue(null)
    const auth = useAuthStore()

    await auth.login({ email: 'rina@mail.test', password: 'x' })
    draft.value.store_name = 'Toko Rahasia'
    await auth.logout()
    expect(draft.value.store_name).toBe('')

    await auth.login({ email: 'rina@mail.test', password: 'x' })
    draft.value.store_name = 'Toko Rahasia'
    auth.expire()
    expect(draft.value.store_name).toBe('')
  })
})

describe('evaluation cleanup', () => {
  it('logout clears saved test answers', async () => {
    api.login.mockResolvedValue({ user: rina, token: 't' })
    api.logout.mockResolvedValue(null)
    const auth = useAuthStore()
    await auth.login({ email: 'rina@mail.test', password: 'x' })
    sessionStorage.setItem('kc-test-41', '{"7":28}')
    sessionStorage.setItem('kc-other', 'keep')
    await auth.logout()
    expect(sessionStorage.getItem('kc-test-41')).toBeNull()
    expect(sessionStorage.getItem('kc-other')).toBe('keep')
  })
})
