import client, { call } from './client'

export const register = (body) => call(client.post('/auth/register', body))
export const login = (body) => call(client.post('/auth/login', body))
export const logout = () => call(client.post('/auth/logout'))
export const me = () => call(client.get('/auth/me'))
