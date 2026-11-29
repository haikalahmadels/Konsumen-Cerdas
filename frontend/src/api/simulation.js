import client, { call } from './client'

export const startSimulation = () => call(client.post('/review-attempts'))
export const getSimulation = (uuid) => call(client.get(`/review-attempts/${uuid}`))
// Items are addressed by their position (1–10) in the session; case ids are never sent to the browser.
export const answerReview = (uuid, position, isFake) => call(client.post(`/review-attempts/${uuid}/answers`, { position, answer_is_fake: isFake }))
