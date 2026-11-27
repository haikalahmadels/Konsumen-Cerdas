import { ref } from 'vue'

const toasts = ref([])
let nextId = 1

function dismiss(id) {
  toasts.value = toasts.value.filter((t) => t.id !== id)
}

function show({ type = 'info', message, duration = 4000 }) {
  const id = nextId++
  toasts.value = [...toasts.value, { id, type, message }]
  if (duration > 0) setTimeout(() => dismiss(id), duration)
  return id
}

export function useToast() {
  return { toasts, show, dismiss }
}
