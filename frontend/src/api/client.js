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
})

client.interceptors.request.use((config) => {
  const token = getToken()
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

export default client
