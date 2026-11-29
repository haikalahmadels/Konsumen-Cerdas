import client, { call, toApiError } from './client'

// F6 (API.md §9). Letter text and PDF come from the server; form data is never kept in browser storage.
export const getTemplates = (target) => call(client.get('/complaint-templates', { params: { target } }))
export const previewLetter = (payload) => call(client.post('/complaint-letters/preview', payload))

// Resolves to { blob, filename }.
export async function downloadLetterPdf(payload) {
  try {
    const res = await client.post('/complaint-letters/pdf', payload, { responseType: 'blob' })
    const match = /filename="?([^";]+)"?/.exec(res.headers['content-disposition'] ?? '')
    return { blob: res.data, filename: match?.[1] ?? 'surat-komplain.pdf' }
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

export const getDrafts = (params) => call(client.get('/me/complaint-drafts', { params }), { full: true })
export const getDraft = (id) => call(client.get(`/me/complaint-drafts/${id}`))
export const createDraft = (payload) => call(client.post('/me/complaint-drafts', payload))
export const updateDraft = (id, payload) => call(client.put(`/me/complaint-drafts/${id}`, payload))
export const deleteDraft = (id) => call(client.delete(`/me/complaint-drafts/${id}`))

export const getAdminTemplates = (params) => call(client.get('/admin/complaint-templates', { params }), { full: true })
export const createAdminTemplate = (payload) => call(client.post('/admin/complaint-templates', payload))
export const updateAdminTemplate = (id, payload) => call(client.put(`/admin/complaint-templates/${id}`, payload))
export const deleteAdminTemplate = (id) => call(client.delete(`/admin/complaint-templates/${id}`))
