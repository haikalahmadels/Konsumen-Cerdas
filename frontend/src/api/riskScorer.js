import client, { call } from './client'

export const getPlatforms = () => call(client.get('/platforms'))
export const getCategories = () => call(client.get('/product-categories'))
export const getIndicators = () => call(client.get('/risk-indicators'))
export const createAssessment = (body) => call(client.post('/assessments', body))
export const getAssessment = (uuid) => call(client.get(`/assessments/${encodeURIComponent(uuid)}`))
// Paginated: resolves to { data, links, meta }.
export const getMyAssessments = (params) => call(client.get('/me/assessments', { params }), { full: true })
