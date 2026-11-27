import { describe, expect, it } from 'vitest'
import { authGuard, safeRedirect } from '@/router/guards'

const as = (role) => ({ role, isAuthenticated: role !== 'guest', isAdmin: role === 'admin' })
const to = (fullPath, meta = {}) => ({ fullPath, meta })

describe('authGuard', () => {
  it('sends guests from a protected page to login with a return path', () => {
    expect(authGuard(to('/akun', { requiresAuth: true }), as('guest'))).toEqual({ path: '/masuk', query: { redirect: '/akun' } })
  })

  it('sends signed-in users away from guest-only pages', () => {
    expect(authGuard(to('/masuk', { guestOnly: true }), as('user'))).toBe('/akun')
  })

  it('hides admin pages from regular users behind the 404 page', () => {
    expect(authGuard(to('/admin', { requiresAdmin: true }), as('user'))).toEqual({ name: 'not-found', params: { pathMatch: ['admin'] } })
  })

  it('asks guests to log in for admin pages', () => {
    expect(authGuard(to('/admin', { requiresAdmin: true }), as('guest'))).toEqual({ path: '/masuk', query: { redirect: '/admin' } })
  })

  it('lets admins and public pages through', () => {
    expect(authGuard(to('/admin', { requiresAdmin: true }), as('admin'))).toBe(true)
    expect(authGuard(to('/'), as('guest'))).toBe(true)
  })
})

describe('safeRedirect', () => {
  it.each([
    ['/cek-toko', '/cek-toko'],
    ['//evil.com', '/akun'],
    ['https://evil.com', '/akun'],
    ['/\\evil.com', '/akun'],
    [undefined, '/akun'],
    [['/a', '/b'], '/akun'],
  ])('%s → %s', (input, expected) => {
    expect(safeRedirect(input)).toBe(expected)
  })
})
