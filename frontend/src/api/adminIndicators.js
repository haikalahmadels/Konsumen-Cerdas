import client, { call } from './client'

// Resolves to { data, meta: { weight_total } }.
export const getAdminIndicators = () => call(client.get('/admin/risk-indicators'), { full: true })
export const updateIndicator = (id, body) => call(client.put(`/admin/risk-indicators/${id}`, body))
export const updateWeights = (body) => call(client.put('/admin/risk-indicators/weights', body), { full: true })
export const createOption = (indicatorId, body) => call(client.post(`/admin/risk-indicators/${indicatorId}/options`, body))
export const updateOption = (id, body) => call(client.put(`/admin/indicator-options/${id}`, body))
export const deleteOption = (id) => call(client.delete(`/admin/indicator-options/${id}`))
