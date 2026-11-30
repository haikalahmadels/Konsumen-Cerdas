<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppLogo from './AppLogo.vue'
import BaseButton from './BaseButton.vue'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()
const links = [
  { to: '/cek-toko', label: 'Cek Toko' },
  { to: '/edukasi', label: 'Edukasi' },
  { to: '/simulasi', label: 'Simulasi' },
  { to: '/surat-komplain', label: 'Surat Komplain' },
  { to: '/statistik', label: 'Statistik' },
]
const fullName = computed(() => auth.user?.name?.trim() || 'Pengguna')
const firstName = computed(() => fullName.value.split(/\s+/)[0])
const initial = computed(() => fullName.value[0].toUpperCase())
const active = computed(() => links.find((l) => route.path.startsWith(l.to))?.to ?? null)

const compact = ref(false)
const onScroll = () => (compact.value = window.scrollY > 16)

// Sliding pill under the active link: measured from the link itself so labels of any width fit.
const list = ref(null)
const pill = ref({ left: 0, width: 0 })
const slide = ref(false) // false while the pill first appears, so it never slides in from a stale spot
async function placePill() {
  await nextTick()
  const el = list.value?.querySelector(`[data-link="${active.value}"]`)
  pill.value = el ? { left: el.offsetLeft, width: el.offsetWidth } : { left: 0, width: 0 }
}
watch(active, (now, before) => {
  slide.value = !!now && !!before
  placePill()
})
onMounted(() => {
  onScroll()
  placePill()
  document.fonts?.ready.then(placePill) // label widths change once Plus Jakarta Sans has loaded
  window.addEventListener('scroll', onScroll, { passive: true })
  window.addEventListener('resize', placePill)
})
onBeforeUnmount(() => {
  window.removeEventListener('scroll', onScroll)
  window.removeEventListener('resize', placePill)
})
</script>

<template>
  <header
    class="fixed inset-x-0 top-0 z-40 hidden border-b transition-[height,background-color,border-color] duration-[var(--dur-base)] md:block"
    :class="compact ? 'is-compact h-14 border-border bg-bg/75 backdrop-blur-xl' : 'h-16 border-transparent bg-bg/40 backdrop-blur-md'"
  >
    <div class="mx-auto flex h-full max-w-[1120px] items-center justify-between gap-3 px-4 lg:gap-6 lg:px-8">
      <AppLogo />
      <nav aria-label="Navigasi utama">
        <ul ref="list" class="relative flex items-center text-sm font-semibold lg:gap-1">
          <li
            v-if="active"
            data-nav-pill
            :data-for="active"
            aria-hidden="true"
            class="pointer-events-none absolute inset-y-1.5 rounded-full border border-primary/30 bg-primary/12 shadow-[0_0_18px_-6px_var(--primary)]"
            :class="slide ? 'transition-[left,width] duration-[var(--dur-enter)] ease-[var(--ease-enter)]' : ''"
            :style="{ left: `${pill.left}px`, width: `${pill.width}px` }"
          />
          <!-- no `relative` here: offsetLeft must be measured against the list for the pill -->
          <li v-for="l in links" :key="l.to">
            <RouterLink
              :to="l.to"
              :data-link="l.to"
              :aria-current="active === l.to ? 'page' : undefined"
              class="relative z-10 inline-flex min-h-11 items-center whitespace-nowrap rounded-full px-3 transition-colors duration-[var(--dur-micro)] lg:px-4"
              :class="active === l.to ? 'text-primary' : 'text-text-muted hover:text-text'"
            >{{ l.label }}</RouterLink>
          </li>
        </ul>
      </nav>
      <div class="flex items-center gap-2">
        <BaseButton v-if="auth.role === 'guest'" to="/masuk" variant="secondary">Masuk</BaseButton>
        <RouterLink
          v-else
          to="/akun"
          :aria-label="`Profil ${fullName}`"
          :aria-current="route.path.startsWith('/akun') ? 'page' : undefined"
          class="press inline-flex min-h-11 items-center gap-2 rounded-full border border-border bg-surface/60 py-1 pl-1 pr-4 text-sm font-bold text-text transition-colors duration-[var(--dur-micro)] hover:border-primary-soft"
          :class="route.path.startsWith('/akun') ? 'border-primary/50' : ''"
        >
          <span aria-hidden="true" class="grid size-8 place-items-center rounded-full bg-primary text-on-primary">{{ initial }}</span>
          <span class="max-w-[10ch] truncate">{{ firstName }}</span>
        </RouterLink>
      </div>
    </div>
  </header>
</template>
