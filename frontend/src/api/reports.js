import client, { call } from './client'

// F7 (API.md §4.1, §10, §12.7). Paginated calls resolve to { data, meta }.
export const getFraudModes = () => call(client.get('/fraud-modes'))
export const createReport = (body) => call(client.post('/community-reports', body))
export const getMyReports = (params) => call(client.get('/me/community-reports', { params }), { full: true })
export const getAdminReports = (params) => call(client.get('/admin/community-reports', { params }), { full: true })
export const moderateReport = (id, body) => call(client.patch(`/admin/community-reports/${id}`, body))

export const REPORT_STATUS = { pending: 'Menunggu ditinjau', approved: 'Disetujui', rejected: 'Ditolak' }
export const rupiah = (n) => `Rp${new Intl.NumberFormat('id-ID').format(n)}`
