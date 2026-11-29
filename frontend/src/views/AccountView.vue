<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ShieldCheck } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import ThemeToggle from '@/components/ThemeToggle.vue'
import EvaluationChecklist from '@/components/EvaluationChecklist.vue'
import { useAuthStore } from '@/stores/auth'
import { useProgressStore } from '@/stores/progress'
import { useToast } from '@/composables/useToast'

const auth = useAuthStore()
const progressStore = useProgressStore()
// Admins run no evaluation; participants see their checklist (refreshed each visit).
if (!auth.isAdmin) progressStore.refresh()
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
  <div class="mx-auto flex w-full max-w-[440px] flex-col gap-6">
    <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Akun</h1>

    <section class="rounded-lg bg-surface p-6 shadow-card dark:border dark:border-border" aria-labelledby="akun-profil">
      <h2 id="akun-profil" class="sr-only">Profil</h2>
      <p class="text-lg font-bold">{{ auth.user?.name }}</p>
      <p class="break-all text-text-muted">{{ auth.user?.email }}</p>
      <span v-if="auth.isAdmin" class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-surface-muted px-3 py-1 text-xs font-bold text-primary">
        <ShieldCheck :size="14" aria-hidden="true" />Admin
      </span>
    </section>

    <EvaluationChecklist v-if="!auth.isAdmin && progressStore.progress" :progress="progressStore.progress" />

    <nav aria-label="Menu akun" class="flex flex-col gap-2">
      <BaseButton v-if="progressStore.progress?.pretest_done" variant="secondary" size="lg" block to="/tes/hasil">Hasil tes</BaseButton>
      <BaseButton variant="secondary" size="lg" block to="/akun/riwayat">Riwayat cek toko</BaseButton>
      <BaseButton variant="secondary" size="lg" block to="/akun/draf-surat">Draf surat</BaseButton>
      <BaseButton variant="secondary" size="lg" block to="/akun/laporan">Laporan saya</BaseButton>
      <BaseButton v-if="auth.isAdmin" variant="secondary" size="lg" block to="/admin">Panel admin</BaseButton>
    </nav>

    <section class="rounded-lg bg-surface p-6 shadow-card dark:border dark:border-border" aria-labelledby="akun-tema">
      <h2 id="akun-tema" class="mb-3 font-bold">Tema tampilan</h2>
      <ThemeToggle />
    </section>

    <BaseButton variant="secondary" size="lg" block :loading="busy" @click="logout">Keluar</BaseButton>
  </div>
</template>
