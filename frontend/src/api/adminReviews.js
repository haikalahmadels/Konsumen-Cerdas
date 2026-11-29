import client, { call } from './client'

// Paginated: resolves to { data, meta } (meta.red_flag_options lists the allowed tags).
export const getAdminReviews = (params) => call(client.get('/admin/review-cases', { params }), { full: true })
export const createReview = (body) => call(client.post('/admin/review-cases', body))
export const updateReview = (id, body) => call(client.put(`/admin/review-cases/${id}`, body))
export const deleteReview = (id) => call(client.delete(`/admin/review-cases/${id}`))
