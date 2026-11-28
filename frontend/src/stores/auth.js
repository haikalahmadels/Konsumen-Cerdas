import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as api from '@/api/auth'
import { getToken, setToken } from '@/api/client'
import { useCekTokoDraft } from '@/composables/useCekTokoDraft'
import { useProgressStore } from './progress'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const ready = ref(false)

  const isAuthenticated = computed(() => !!user.value)
  const role = computed(() => user.value?.role ?? 'guest')
  const isAdmin = computed(() => role.value === 'admin')

  function clear() {
    user.value = null
    setToken(null)
    // shared campus PCs: the next person must not see this user's half-filled answers or progress
    useCekTokoDraft().reset()
    useProgressStore().reset()
    try {
      Object.keys(sessionStorage)
        .filter((k) => k.startsWith('kc-test-'))
        .forEach((k) => sessionStorage.removeItem(k))
    } catch {
      // storage blocked: nothing was saved
    }
  }

  async function init() {
    if (getToken()) {
      try {
        user.value = await api.me()
      } catch (err) {
        // Only an explicit 401 means the token is dead; keep it through network hiccups.
        if (err?.status === 401) clear()
      }
    }
    ready.value = true
  }

  async function start(session) {
    setToken(session.token)
    user.value = session.user
    return session.user
  }

  const register = async (body) => start(await api.register(body))
  const login = async (body) => start(await api.login(body))

  async function logout() {
    try {
      await api.logout()
    } catch {
      // the local session ends either way
    }
    clear()
  }

  // Token expired or revoked server-side: drop the session without calling the API.
  const expire = clear

  return { user, ready, isAuthenticated, role, isAdmin, init, register, login, logout, expire }
})
