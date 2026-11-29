import client, { call } from './client'

// Admin master lists (API.md §12.6): resource = 'platforms' | 'product-categories' | 'fraud-modes'.
// shortcut: one page of 100; these lists hold a handful of rows — add paging if one ever passes 100.
export const getMaster = (resource) => call(client.get(`/admin/${resource}`, { params: { per_page: 100 } }), { full: true })
export const createMaster = (resource, body) => call(client.post(`/admin/${resource}`, body))
export const updateMaster = (resource, id, body) => call(client.put(`/admin/${resource}/${id}`, body))
export const deleteMaster = (resource, id) => call(client.delete(`/admin/${resource}/${id}`))
