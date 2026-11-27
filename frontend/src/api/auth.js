import client, { toApiError } from './client'

// Each call returns `data.data` from the API, or throws a normalized error (see toApiError).
async function call(request) {
  try {
    const res = await request
    return res.data?.data ?? null
  } catch (err) {
    throw toApiError(err)
  }
}

export const register = (body) => call(client.post('/auth/register', body))
export const login = (body) => call(client.post('/auth/login', body))
export const logout = () => call(client.post('/auth/logout'))
export const me = () => call(client.get('/auth/me'))
