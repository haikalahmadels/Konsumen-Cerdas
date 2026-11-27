// Route meta flags: requiresAuth, requiresAdmin, guestOnly.
// `auth` is the auth store (or anything with role / isAuthenticated / isAdmin).
export function authGuard(to, auth) {
  const toLogin = { path: '/masuk', query: { redirect: to.fullPath } }

  if (to.meta.requiresAdmin && !auth.isAdmin) {
    if (!auth.isAuthenticated) return toLogin
    // Regular users get the 404 page, so the admin area is not advertised.
    const segments = to.fullPath.split(/[?#]/)[0].split('/').filter(Boolean)
    return { name: 'not-found', params: { pathMatch: segments } }
  }
  if (to.meta.requiresAuth && !auth.isAuthenticated) return toLogin
  if (to.meta.guestOnly && auth.isAuthenticated) return '/akun'
  return true
}

// Only same-site paths are allowed as post-login destinations (blocks //evil.com, https://…, /\evil.com).
export function safeRedirect(value) {
  if (typeof value !== 'string' || !value.startsWith('/') || value.startsWith('//') || value.startsWith('/\\')) return '/akun'
  return value
}
