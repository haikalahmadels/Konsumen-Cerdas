import client, { call } from './client'

// Paginated: resolves to { data, links, meta }.
export const getAdminModules = (params) => call(client.get('/admin/modules', { params }), { full: true })
export const createModule = (body) => call(client.post('/admin/modules', body))
export const updateModule = (id, body) => call(client.put(`/admin/modules/${id}`, body))
export const deleteModule = (id) => call(client.delete(`/admin/modules/${id}`))
