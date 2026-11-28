<script setup>
import { computed, onMounted, ref } from 'vue'
import { ChevronDown, CircleCheck, CircleX } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseCard from '@/components/BaseCard.vue'
import EmptyState from '@/components/EmptyState.vue'
import KikoMascot from '@/components/KikoMascot.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getResults } from '@/api/evaluation'
import { useProgressStore } from '@/stores/progress'

const progressStore = useProgressStore()
const results = ref(null)
const status = ref('loading') // loading | ready | error

const num = (n, dp = 2) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: dp, maximumFractionDigits: dp }).format(n)
const post = computed(() => results.value?.post)
const pre = computed(() => results.value?.pre)
const improved = computed(() => post.value && pre.value && post.value.score > pre.value.score)
const kiko = computed(() =>
  !post.value
    ? { mood: 'ready', line: 'Pre-test selesai. Sekarang saatnya belajar!' }
    : improved.value
      ? { mood: 'proud', line: `Skormu naik ${num(post.value.score - pre.value.score, 0)} poin. Kamu makin cerdas belanja!` }
      : { mood: 'encourage', line: 'Terima kasih sudah ikut. Yuk ulas lagi modulnya.' },
)

onMounted(async () => {
  try {
    const [r] = await Promise.all([getResults(), progressStore.refresh()])
    results.value = r
    status.value = r?.pre ? 'ready' : 'empty'
  } catch {
    status.value = 'error'
  }
})
</script>

<template>
  <div class="mx-auto flex w-full max-w-[720px] flex-col gap-6">
    <Skeleton v-if="status === 'loading'" shape="card" />
    <EmptyState v-else-if="status === 'empty'" mood="thinking" title="Belum ada hasil tes." action-label="Kerjakan pre-test" action-to="/tes/pre" />
    <EmptyState v-else-if="status === 'error'" mood="confused" title="Hasil gagal dimuat." description="Periksa koneksi kamu, lalu muat ulang halaman." />

    <template v-else>
      <div class="flex items-center gap-4">
        <KikoMascot :mood="kiko.mood" :size="84" />
        <div>
          <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Hasil tes</h1>
          <p class="font-semibold">{{ kiko.line }}</p>
        </div>
      </div>

      <div class="grid gap-3 sm:grid-cols-2">
        <BaseCard>
          <p class="text-sm font-semibold text-text-muted">Pre-test</p>
          <p class="text-3xl font-extrabold">{{ num(pre.score) }}</p>
        </BaseCard>
        <BaseCard>
          <p class="text-sm font-semibold text-text-muted">Post-test</p>
          <p class="text-3xl font-extrabold">{{ post ? num(post.score) : '—' }}</p>
          <p v-if="!post" class="text-sm text-text-muted">Terbuka setelah 3 modul dan 1 cek toko.</p>
        </BaseCard>
      </div>

      <BaseCard v-if="post" variant="muted">
        <p class="text-sm font-semibold">Peningkatan (N-gain)</p>
        <p v-if="results.n_gain !== null" class="text-xl font-bold">{{ num(results.n_gain) }} ({{ results.n_gain_category }})</p>
        <p v-else>N-gain tidak dihitung karena skor pre-test sudah 100.</p>
      </BaseCard>

      <BaseButton v-if="post && progressStore.progress && !progressStore.progress.sus_done" to="/sus" size="lg">Isi kuesioner kepuasan</BaseButton>
      <BaseButton v-else-if="!post" to="/edukasi" size="lg">Lanjut belajar</BaseButton>

      <section v-if="results.review.length" aria-labelledby="pembahasan">
        <h2 id="pembahasan" class="mb-3 text-xl font-bold">Pembahasan</h2>
        <ul class="flex flex-col gap-2">
          <li v-for="(r, i) in results.review" :key="r.question_id">
            <details class="rounded-md bg-surface p-3 text-sm shadow-card dark:border dark:border-border">
              <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3">
                <span class="flex items-start gap-2">
                  <component :is="r.is_correct ? CircleCheck : CircleX" :size="18" class="mt-0.5 shrink-0" :class="r.is_correct ? 'text-risk-low' : 'text-error'" aria-hidden="true" />
                  <span><span class="sr-only">{{ r.is_correct ? 'Benar' : 'Salah' }}: </span>{{ i + 1 }}. {{ r.question_text }}</span>
                </span>
                <ChevronDown :size="18" class="shrink-0" aria-hidden="true" />
              </summary>
              <dl class="mt-2 flex flex-col gap-1">
                <div><dt class="inline font-semibold">Jawabanmu: </dt><dd class="inline">{{ r.your_option }}</dd></div>
                <div><dt class="inline font-semibold">Jawaban benar: </dt><dd class="inline">{{ r.correct_option }}</dd></div>
                <div><dt class="inline font-semibold">Pembahasan: </dt><dd class="inline">{{ r.explanation }}</dd></div>
              </dl>
            </details>
          </li>
        </ul>
      </section>
    </template>
  </div>
</template>
