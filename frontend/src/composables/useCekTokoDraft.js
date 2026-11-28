import { ref, watch } from 'vue'

const KEY = 'kc-cek-toko'
const empty = () => ({ platform_id: null, product_category_id: null, store_name: '', answers: {} })

function load() {
  try {
    return { ...empty(), ...JSON.parse(sessionStorage.getItem(KEY) ?? '{}') }
  } catch {
    return empty()
  }
}

function save(value) {
  try {
    sessionStorage.setItem(KEY, JSON.stringify(value))
  } catch {
    // storage blocked: answers last until the page is closed
  }
}

// One draft per tab, so a refresh mid-questionnaire keeps the answers (sessionStorage, not localStorage).
const draft = ref(load())
watch(draft, save, { deep: true, flush: 'sync' })

function reset() {
  draft.value = empty()
  try {
    sessionStorage.removeItem(KEY)
  } catch {
    // nothing stored
  }
}

export function useCekTokoDraft() {
  return { draft, reset }
}
