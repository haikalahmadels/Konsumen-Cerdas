import { ref } from 'vue'

const KEY = 'kc-theme'
const MODES = ['light', 'dark', 'system']

function readStored() {
  try {
    const v = localStorage.getItem(KEY)
    return MODES.includes(v) ? v : 'dark' // UI Sinematik: dark until the user picks
  } catch {
    return 'dark'
  }
}

const media = typeof window !== 'undefined' && window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null

// Module-level singleton: one theme for the whole app.
const mode = ref(readStored())
const isDark = ref(false)

function apply() {
  isDark.value = mode.value === 'dark' || (mode.value === 'system' && !!media?.matches)
  document.documentElement.classList.toggle('dark', isDark.value)
}

media?.addEventListener?.('change', () => {
  if (mode.value === 'system') apply()
})
apply()

function setMode(next) {
  if (!MODES.includes(next)) return
  mode.value = next
  try {
    localStorage.setItem(KEY, next)
  } catch {
    // storage blocked: the choice lasts for this page only
  }
  apply()
}

export function useTheme() {
  return { mode, isDark, setMode }
}
