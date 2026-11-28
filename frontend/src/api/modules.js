import client, { call } from './client'

export const getModules = (params) => call(client.get('/modules', { params }))
export const getModule = (slug) => call(client.get(`/modules/${encodeURIComponent(slug)}`))
export const completeModule = (slug) => call(client.post(`/modules/${encodeURIComponent(slug)}/complete`))
