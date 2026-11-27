import { beforeEach, describe, expect, it } from 'vitest'
import client, { setToken, toApiError } from '@/api/client'

const runRequestInterceptors = async (config) => {
  let c = config
  for (const h of client.interceptors.request.handlers) if (h) c = await h.fulfilled(c)
  return c
}

beforeEach(() => localStorage.clear())

describe('api client', () => {
  it('sends JSON accept header', () => {
    expect(client.defaults.headers.Accept ?? client.defaults.headers.common.Accept).toBe('application/json')
  })

  it('adds the bearer token only when one is stored', async () => {
    const without = await runRequestInterceptors({ headers: {} })
    expect(without.headers.Authorization).toBeUndefined()
    setToken('12|abc')
    const withToken = await runRequestInterceptors({ headers: {} })
    expect(withToken.headers.Authorization).toBe('Bearer 12|abc')
  })

  it('setToken(null) removes the token', () => {
    setToken('x')
    setToken(null)
    expect(localStorage.getItem('kc-token')).toBeNull()
  })
})

describe('toApiError', () => {
  it('keeps validation errors from a 422', () => {
    const e = toApiError({ response: { status: 422, data: { message: 'Email wajib diisi.', errors: { email: ['Email wajib diisi.'] } } } })
    expect(e).toEqual({ status: 422, message: 'Email wajib diisi.', code: undefined, errors: { email: ['Email wajib diisi.'] } })
  })

  it('keeps the business code', () => {
    expect(toApiError({ response: { status: 429, data: { message: 'Terlalu banyak', code: 'TOO_MANY_REQUESTS' } } }).code).toBe('TOO_MANY_REQUESTS')
  })

  it('explains network failures in Indonesian', () => {
    expect(toApiError({ request: {} })).toEqual({
      status: 0,
      message: 'Tidak bisa terhubung ke server. Periksa koneksi kamu.',
      code: undefined,
      errors: {},
    })
  })
})
