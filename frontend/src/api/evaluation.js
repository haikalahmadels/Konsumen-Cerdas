import client, { call } from './client'

export const getProgress = () => call(client.get('/me/progress'))
export const startTest = (type) => call(client.post(`/tests/${type}/attempts`))
export const submitTest = (attemptId, answers) => call(client.post(`/test-attempts/${attemptId}/submit`, { answers }))
export const getResults = () => call(client.get('/me/test-results'))
export const submitSus = (body) => call(client.post('/sus-responses', body))
