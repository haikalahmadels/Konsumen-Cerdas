import client, { call, toApiError } from './client'

// Paginated: resolves to { data, meta }.
export const getAdminQuestions = (params) => call(client.get('/admin/questions', { params }), { full: true })
export const createQuestion = (body) => call(client.post('/admin/questions', body))
export const updateQuestion = (id, body) => call(client.put(`/admin/questions/${id}`, body))
export const deleteQuestion = (id) => call(client.delete(`/admin/questions/${id}`))

// CSV for SPSS/Excel (API.md §12.2). Resolves to { blob, filename }.
export async function downloadEvaluationCsv(completedOnly = true) {
  try {
    const res = await client.get('/admin/exports/evaluation', { params: { completed_only: completedOnly }, responseType: 'blob' })
    const match = /filename="?([^";]+)"?/.exec(res.headers?.['content-disposition'] ?? '')
    return { blob: res.data, filename: match?.[1] ?? 'evaluasi-konsumencerdas.csv' }
  } catch (err) {
    throw toApiError(err)
  }
}
