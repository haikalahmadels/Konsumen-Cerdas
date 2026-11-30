<script setup>
import { RouterLink } from 'vue-router'
import AppLogo from './AppLogo.vue'

const year = new Date().getFullYear()
const links = [
  { to: '/cek-toko', label: 'Cek Toko' },
  { to: '/edukasi', label: 'Edukasi' },
  { to: '/simulasi', label: 'Simulasi' },
  { to: '/surat-komplain', label: 'Surat Komplain' },
  { to: '/statistik', label: 'Statistik' },
  { to: '/kebijakan-privasi', label: 'Kebijakan Privasi' },
]
</script>

<template>
  <footer class="border-t border-border bg-surface">
    <div class="mx-auto flex max-w-[1120px] flex-col gap-6 px-4 py-10 text-sm md:flex-row md:items-start md:justify-between md:px-6 lg:px-8">
      <div class="flex max-w-xs flex-col gap-2">
        <AppLogo />
        <p class="text-text-muted">Cek dulu, baru bayar. Alat bantu belanja online yang lebih aman untuk konsumen Indonesia.</p>
      </div>
      <nav aria-label="Tautan footer">
        <ul class="grid grid-cols-2 gap-x-6 font-semibold sm:grid-cols-3">
          <li v-for="l in links" :key="l.to"><RouterLink :to="l.to" class="inline-flex min-h-11 items-center text-text-muted transition-colors hover:text-text">{{ l.label }}</RouterLink></li>
        </ul>
      </nav>
    </div>
    <div class="border-t border-border">
      <p class="mx-auto max-w-[1120px] px-4 py-4 text-xs text-text-muted md:px-6 lg:px-8">© {{ year }} KonsumenCerdas · Proyek literasi digital</p>
    </div>
  </footer>
</template>
