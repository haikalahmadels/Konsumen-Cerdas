<script setup>
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { BookOpen, House, LogIn, MessageSquareText, ShieldCheck, UserRound } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()
const items = computed(() => [
  { to: '/', label: 'Beranda', icon: House },
  { to: '/cek-toko', label: 'Cek Toko', icon: ShieldCheck },
  { to: '/edukasi', label: 'Edukasi', icon: BookOpen },
  { to: '/simulasi', label: 'Simulasi', icon: MessageSquareText },
  auth.role === 'guest' ? { to: '/masuk', label: 'Masuk', icon: LogIn } : { to: '/akun', label: 'Profil', icon: UserRound },
])
const isActive = (to) => (to === '/' ? route.path === '/' : route.path.startsWith(to))
</script>

<template>
  <nav aria-label="Navigasi utama" class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-bg/80 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl md:hidden">
    <ul class="grid h-16 grid-cols-5">
      <li v-for="item in items" :key="item.to">
        <RouterLink
          :to="item.to"
          :aria-current="isActive(item.to) ? 'page' : undefined"
          class="flex h-full flex-col items-center justify-center gap-0.5 text-[11px] font-semibold"
          :class="isActive(item.to) ? 'text-primary' : 'text-text-muted'"
        >
          <component :is="item.icon" :size="22" aria-hidden="true" class="transition-transform duration-[var(--dur-base)]" :class="isActive(item.to) ? '-translate-y-0.5 scale-110 drop-shadow-[0_0_8px_var(--primary)]' : ''" />{{ item.label }}
        </RouterLink>
      </li>
    </ul>
  </nav>
</template>
