import { reactive } from 'vue'

// shortcut: placeholder role holder so layouts can switch nav; replace with the Pinia auth store in the auth (F0) plan.
export const session = reactive({ role: 'guest' }) // guest | user | admin
