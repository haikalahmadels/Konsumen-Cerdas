import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getProgress } from '@/api/evaluation'

// GET /me/progress (API.md §3.5). Refreshed after login and after each evaluation step.
export const useProgressStore = defineStore('progress', () => {
  const progress = ref(null)

  async function refresh() {
    try {
      progress.value = await getProgress()
    } catch {
      progress.value = null
    }
    return progress.value
  }

  const reset = () => (progress.value = null)

  return { progress, refresh, reset }
})
