<script setup>
import { CircleCheck } from 'lucide-vue-next'
import { vSplit } from '@/directives/motion'
import { vReveal } from '@/directives/reveal'

// Split layout for Masuk / Daftar (UI Sinematik): brand panel on the left (md+), the form card on the right.
const points = ['Riwayat cek toko tersimpan', 'Ikut pre-test dan post-test', 'Simpan draf surat dan kirim laporan']
</script>

<template>
  <div class="mx-auto grid w-full max-w-[980px] items-center gap-8 md:grid-cols-[1fr_440px] md:py-6">
    <section class="relative hidden overflow-hidden rounded-[28px] border border-primary/20 p-10 md:block" aria-hidden="true">
      <div class="absolute inset-0 -z-10 bg-[radial-gradient(520px_380px_at_20%_10%,color-mix(in_srgb,var(--primary)_32%,transparent),transparent_70%),radial-gradient(420px_300px_at_100%_100%,color-mix(in_srgb,var(--accent)_20%,transparent),transparent_70%)]" />
      <p class="text-xs font-extrabold uppercase tracking-[.16em] text-primary">KonsumenCerdas</p>
      <p v-split class="mt-3 text-4xl font-extrabold leading-[1.08] tracking-tight">Belanja lebih <span class="text-glow">tenang</span>, mulai dari sini.</p>
      <ul v-reveal="{ stagger: 90 }" class="mt-8 flex flex-col gap-3">
        <li v-for="p in points" :key="p" class="flex items-center gap-3 text-text-muted"><CircleCheck :size="20" class="text-primary" />{{ p }}</li>
      </ul>
    </section>
    <slot />
  </div>
</template>
