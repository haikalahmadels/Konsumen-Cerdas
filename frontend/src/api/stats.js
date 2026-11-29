import client, { call } from './client'

export const getStats = (params) => call(client.get('/stats', { params }))
export const getAdminStats = (params) => call(client.get('/admin/stats', { params }))
