<script setup>
import { RouterLink } from 'vue-router'
import ThemeToggle from './ThemeToggle.vue'
import { session } from '@/stores/session'
</script>

<template>
  <footer class="border-t border-border bg-surface">
    <div class="mx-auto flex max-w-[1120px] flex-col gap-4 px-4 py-8 text-sm md:flex-row md:items-center md:justify-between md:px-6 lg:px-8">
      <ul class="flex flex-wrap gap-x-2 font-semibold">
        <li><RouterLink to="/surat-komplain" class="inline-flex min-h-11 items-center px-2 text-text-muted hover:text-text">Surat Komplain</RouterLink></li>
        <li><RouterLink to="/statistik" class="inline-flex min-h-11 items-center px-2 text-text-muted hover:text-text">Statistik</RouterLink></li>
        <li><RouterLink to="/kebijakan-privasi" class="inline-flex min-h-11 items-center px-2 text-text-muted hover:text-text">Kebijakan Privasi</RouterLink></li>
      </ul>
      <!-- on phones guests have no Akun menu, so the theme switch lives here -->
      <ThemeToggle v-if="session.role === 'guest'" class="md:hidden" />
    </div>
  </footer>
</template>
