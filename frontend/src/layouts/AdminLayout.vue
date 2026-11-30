<script setup>
import { ref } from 'vue'
import { RouterLink, RouterView, useRouter } from 'vue-router'
import { ExternalLink, LogOut, Menu, X } from 'lucide-vue-next'
import AppLogo from '@/components/AppLogo.vue'
import BaseButton from '@/components/BaseButton.vue'
import RouteProgress from '@/components/RouteProgress.vue'
import ToastHost from '@/components/ToastHost.vue'
import { useToast } from '@/composables/useToast'
import { useAuthStore } from '@/stores/auth'

// Links are filled in by the admin feature plan; layout only (no Kiko, function first).
defineProps({ links: { type: Array, default: () => [] } }) // { to, label }[]
const open = ref(false)

const auth = useAuthStore()
const router = useRouter()
const { show } = useToast()
const busy = ref(false)
async function logout() {
  busy.value = true
  await auth.logout()
  busy.value = false
  show({ type: 'info', message: 'Kamu sudah keluar.' })
  router.replace('/')
}
</script>

<template>
  <div class="min-h-dvh lg:flex">
    <RouteProgress />
    <div class="flex items-center justify-between border-b border-border bg-surface px-4 py-2 lg:hidden">
      <AppLogo />
      <button type="button" class="inline-flex min-h-11 min-w-11 items-center justify-center" :aria-expanded="open" aria-controls="admin-nav" :aria-label="open ? 'Tutup menu' : 'Buka menu'" @click="open = !open">
        <component :is="open ? X : Menu" :size="22" aria-hidden="true" />
      </button>
    </div>
    <aside id="admin-nav" class="flex-col border-r border-border bg-surface/70 p-4 backdrop-blur-xl lg:sticky lg:top-0 lg:flex lg:h-dvh lg:w-64" :class="open ? 'flex' : 'hidden'">
      <div class="mb-4 hidden lg:block"><AppLogo /></div>
      <nav aria-label="Menu admin">
        <ul class="flex flex-col gap-1 text-sm font-semibold">
          <li v-for="l in links" :key="l.to">
            <RouterLink :to="l.to" class="flex min-h-11 items-center rounded-sm px-3 text-text-muted hover:bg-surface-muted" active-class="bg-primary/12 text-primary shadow-[inset_2px_0_0_var(--primary)]">{{ l.label }}</RouterLink>
          </li>
        </ul>
      </nav>
      <div class="mt-4 flex flex-col gap-1 border-t border-border pt-4 text-sm font-semibold lg:mt-auto">
        <RouterLink to="/" data-action="site" class="flex min-h-11 items-center gap-2 rounded-sm px-3 text-text-muted hover:bg-surface-muted hover:text-text">
          <ExternalLink :size="16" aria-hidden="true" />Lihat situs
        </RouterLink>
        <BaseButton data-action="logout" variant="danger-ghost" class="!justify-start px-3" :loading="busy" @click="logout"><LogOut :size="16" aria-hidden="true" />Keluar</BaseButton>
      </div>
    </aside>
    <main class="flex-1 p-4 md:p-6"><RouterView /></main>
    <ToastHost />
  </div>
</template>
