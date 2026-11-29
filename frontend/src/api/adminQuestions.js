import client, { call, toApiError } from './client'

// Paginated: resolves to { data, meta }.
export const getAdminQuestions = (params) => call(client.get('/admin/questions', { params }), { full: true })
export const createQuestion = (body) => call(client.post('/admin/questions', body))
export const updateQuestion = (id, body) => call(client.put(`/admin/questions/${id}`, body))
export const deleteQuestion = (id) => call(client.delete(`/admin/questions/${id}`))

// CSV downloads for SPSS/Excel. Resolve to { blob, filename }.
async function downloadCsv(path, params, fallback) {
  try {
    const res = await client.get(path, { params, responseType: 'blob' })
    const match = /filename="?([^";]+)"?/.exec(res.headers?.['content-disposition'] ?? '')
    return { blob: res.data, filename: match?.[1] ?? fallback }
  } catch (err) {
    // a blob error body hides the JSON message
    if (err?.response?.data instanceof Blob) {
      try {
        err.response.data = JSON.parse(await err.response.data.text())
      } catch {
        err.response.data = null
      }
    }
    throw toApiError(err)
  }
}

// API.md §12.2
export const downloadEvaluationCsv = (completedOnly = true) =>
  downloadCsv('/admin/exports/evaluation', { completed_only: completedOnly }, 'evaluasi-konsumencerdas.csv')

// 0/1 per participant × question, the input of research/instrumen.py
export const downloadItemsCsv = ({ type, from, to }) => downloadCsv('/admin/exports/items', { type, from, to }, `butir-${type}.csv`)
