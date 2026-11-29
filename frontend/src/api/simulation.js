import client, { call } from './client'

export const startSimulation = () => call(client.post('/review-attempts'))
export const getSimulation = (uuid) => call(client.get(`/review-attempts/${uuid}`))
export const answerReview = (uuid, caseId, isFake) => call(client.post(`/review-attempts/${uuid}/answers`, { review_case_id: caseId, answer_is_fake: isFake }))
