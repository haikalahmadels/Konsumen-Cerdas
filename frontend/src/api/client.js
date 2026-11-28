import axios from 'axios'

const TOKEN_KEY = 'kc-token'

export function getToken() {
  try {
    return localStorage.getItem(TOKEN_KEY)
  } catch {
    return null
  }
}

export function setToken(token) {
  try {
    if (token) localStorage.setItem(TOKEN_KEY, token)
    else localStorage.removeItem(TOKEN_KEY)
  } catch {
    // storage blocked: the session lasts for this page only
  }
}

// Normalized error: { status, message, code?, errors } (docs/API.md §1.4).
export function toApiError(err) {
  if (err?.response) {
    const { status, data } = err.response
    return {
      status,
      message: data?.message ?? 'Terjadi kesalahan di server.',
      code: data?.code,
      errors: data?.errors ?? {},
    }
  }
  return { status: 0, message: 'Tidak bisa terhubung ke server. Periksa koneksi kamu.', code: undefined, errors: {} }
}

const client = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL,
  headers: { Accept: 'application/json' },
  timeout: 10000, // a hanging API must not leave the app blank (main.js awaits /auth/me)
})

client.interceptors.request.use((config) => {
  const token = getToken()
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

// Resolves to the API's `data` (or the whole body with `full`), or throws a normalized error.
export async function call(request, { full = false } = {}) {
  try {
    const res = await request
    return full ? res.data : (res.data?.data ?? null)
  } catch (err) {
    throw toApiError(err)
  }
}

// Set by main.js: ends the local session when the server says the token is dead.
let onUnauthorized = () => {}
export function setUnauthorizedHandler(fn) {
  onUnauthorized = fn
}

client.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err?.response?.status === 401 && err.config?.headers?.Authorization) onUnauthorized()
    return Promise.reject(err)
  },
)

export default client
