<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppLogo from './AppLogo.vue'
import BaseButton from './BaseButton.vue'
import ThemeToggle from './ThemeToggle.vue'
import { session } from '@/stores/session'

const route = useRoute()
const links = [
  { to: '/cek-toko', label: 'Cek Toko' },
  { to: '/edukasi', label: 'Edukasi' },
  { to: '/simulasi', label: 'Simulasi' },
  { to: '/surat-komplain', label: 'Surat Komplain' },
  { to: '/statistik', label: 'Statistik' },
]

const compact = ref(false)
const onScroll = () => (compact.value = window.scrollY > 16)
onMounted(() => {
  onScroll()
  window.addEventListener('scroll', onScroll, { passive: true })
})
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll))
</script>

<template>
  <header
    class="fixed inset-x-0 top-0 z-40 hidden border-b border-border bg-surface transition-[height,box-shadow] duration-[var(--dur-base)] md:block"
    :class="compact ? 'is-compact h-14 shadow-card' : 'h-16'"
  >
    <div class="mx-auto flex h-full max-w-[1120px] items-center justify-between gap-6 px-6 lg:px-8">
      <AppLogo />
      <nav aria-label="Navigasi utama">
        <ul class="flex items-center gap-1 text-sm font-semibold">
          <li v-for="l in links" :key="l.to">
            <RouterLink
              :to="l.to"
              :aria-current="route.path.startsWith(l.to) ? 'page' : undefined"
              class="inline-flex min-h-11 items-center rounded-sm px-3"
              :class="route.path.startsWith(l.to) ? 'text-primary' : 'text-text-muted hover:text-text'"
            >{{ l.label }}</RouterLink>
          </li>
        </ul>
      </nav>
      <div class="flex items-center gap-2">
        <ThemeToggle compact />
        <BaseButton v-if="session.role === 'guest'" to="/masuk" variant="secondary">Masuk</BaseButton>
        <BaseButton v-else to="/akun" variant="ghost">Akun</BaseButton>
      </div>
    </div>
  </header>
</template>
