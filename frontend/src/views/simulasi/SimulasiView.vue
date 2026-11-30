<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { Info } from 'lucide-vue-next'
import { startSimulation } from '@/api/simulation'
import BaseButton from '@/components/BaseButton.vue'
import EmptyState from '@/components/EmptyState.vue'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth = useAuthStore()
const status = ref('idle') // idle | starting | locked | unavailable | error
const message = ref('')

async function start() {
  status.value = 'starting'
  try {
    const session = await startSimulation()
    router.push(`/simulasi/${session.uuid}`)
  } catch (err) {
    message.value = err?.message ?? 'Sesi gagal dimulai. Coba lagi.'
    status.value = err?.code === 'PRETEST_REQUIRED' ? 'locked' : err?.status === 503 ? 'unavailable' : 'error'
  }
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-[640px] flex-col gap-4">
    <!-- PRD F3: signed-in participants practise after the pre-test -->
    <EmptyState
      v-if="status === 'locked'"
      mood="ready"
      title="Kerjakan pre-test dulu, ya."
      description="Simulasi terbuka setelah pre-test selesai, supaya hasil belajarmu bisa diukur."
      action-label="Kerjakan pre-test"
      action-to="/tes/pre"
    />
    <EmptyState v-else-if="status === 'unavailable'" mood="confused" title="Simulasi belum tersedia." :description="message" />

    <template v-else>
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Simulasi ulasan palsu</h1>
      <p class="text-text-muted">
        Kamu akan melihat 10 ulasan toko fiktif. Tebak mana yang asli dan mana yang palsu. Setelah menjawab, kamu langsung
        melihat alasannya dan tanda bahaya yang perlu diperhatikan.
      </p>
      <ul class="list-disc pl-5 text-sm text-text-muted">
        <li>Semua nama toko, produk, dan pengulas di sini fiktif.</li>
        <li>Lima ulasan asli dan lima ulasan palsu, dengan urutan acak.</li>
        <li>Kira-kira 5 menit.</li>
      </ul>

      <p v-if="auth.role === 'guest'" class="flex items-start gap-2 rounded-md bg-surface-muted p-3 text-sm">
        <Info :size="18" class="mt-0.5 shrink-0 text-primary" aria-hidden="true" />
        <span>
          Masuk dulu supaya sesi ini tercatat untuk syarat post-test.
          <RouterLink to="/masuk?redirect=/simulasi" class="-my-3 inline-block py-3 font-semibold text-primary underline">Masuk</RouterLink>
        </span>
      </p>

      <p v-if="status === 'error'" role="alert" class="font-semibold text-error">{{ message }}</p>
      <BaseButton size="lg" :loading="status === 'starting'" class="self-start" @click="start">Mulai latihan</BaseButton>
    </template>
  </div>
</template>
