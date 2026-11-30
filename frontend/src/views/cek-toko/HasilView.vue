<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { BookOpen, ChevronDown } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseCard from '@/components/BaseCard.vue'
import Disclaimer from '@/components/Disclaimer.vue'
import EmptyState from '@/components/EmptyState.vue'
import KikoMascot from '@/components/KikoMascot.vue'
import ParticleBurst from '@/components/ParticleBurst.vue'
import ReasonItem from '@/components/ReasonItem.vue'
import RiskBadge from '@/components/RiskBadge.vue'
import RiskGauge from '@/components/RiskGauge.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getAssessment } from '@/api/riskScorer'

// DESIGN_SYSTEM §6.1 (layout) and §8.1 (Kiko moments 2–4).
const LEVEL = {
  rendah: { mood: 'happy', line: 'Kelihatannya aman. Tetap bayar lewat sistem resmi, ya.', action: 'Lihat tips belanja aman' },
  sedang: { mood: 'thinking', line: 'Hmm, ada yang perlu dicek ulang.', action: 'Cek ulang identitas toko' },
  tinggi: { mood: 'caution', line: 'Tahan dulu, ya. Kita cek bareng.', action: 'Pelajari cara bayar aman' },
}

const route = useRoute()
const result = ref(null)
const status = ref('loading') // loading | ready | not-found | error
const ready = ref(false) // gauge finished: reveal the reasons

const level = computed(() => LEVEL[result.value?.risk_level] ?? LEVEL.sedang)
const answerByCode = computed(() => Object.fromEntries((result.value?.answers ?? []).map((a) => [a.code, a])))
const warnings = computed(() =>
  (result.value?.reasons ?? []).map((r) => ({ code: r.code, label: answerByCode.value[r.code]?.question ?? '', title: answerByCode.value[r.code]?.option ?? r.code, text: r.explanation })),
)
const positives = computed(() => (result.value?.answers ?? []).filter((a) => a.risk_value === 0).map((a) => ({ code: a.code, label: a.question, title: a.option })))

async function load() {
  status.value = 'loading'
  try {
    result.value = await getAssessment(route.params.uuid)
    status.value = 'ready'
  } catch (err) {
    status.value = err?.status === 404 ? 'not-found' : 'error'
  }
}
onMounted(load)
</script>

<template>
  <div v-if="status === 'loading'" class="grid gap-6 lg:grid-cols-[1fr_1.25fr]">
    <Skeleton shape="card" />
    <Skeleton shape="chart" />
  </div>

  <EmptyState
    v-else-if="status === 'not-found'"
    mood="confused"
    title="Hasil tidak ditemukan."
    description="Tautan hasil ini mungkin salah atau sudah tidak berlaku."
    action-label="Cek toko lain"
    action-to="/cek-toko"
  />

  <div v-else-if="status === 'error'" class="flex flex-col items-center">
    <EmptyState mood="confused" title="Hasil gagal dimuat." description="Periksa koneksi kamu, lalu coba lagi." />
    <BaseButton @click="load">Coba lagi</BaseButton>
  </div>

  <div v-else class="grid gap-6 lg:grid-cols-[1fr_1.25fr]">
    <h1 class="sr-only">Hasil cek toko</h1>
    <!-- self-start: the score card keeps its own height instead of stretching to the reasons column -->
    <BaseCard class="relative flex flex-col items-center gap-3 overflow-hidden text-center lg:self-start">
      <ParticleBurst v-if="result.risk_level === 'rendah'" :delay="1400" />
      <div class="flex items-center gap-3 text-left lg:flex-col lg:text-center">
        <KikoMascot :mood="level.mood" :size="72" />
        <p class="text-lg font-extrabold">{{ level.line }}</p>
      </div>
      <RiskGauge :score="result.total_score" :level="result.risk_level" @done="ready = true" />
      <RiskBadge :level="result.risk_level" :score="result.total_score" />
      <p class="text-sm font-semibold">{{ result.message }}</p>
      <p v-if="result.is_overridden && result.override_reason" class="text-sm text-text-muted">{{ result.override_reason }}</p>
      <Disclaimer />
    </BaseCard>

    <section aria-labelledby="alasan">
      <h2 id="alasan" class="text-xl font-bold">Kenapa hasilnya begini?</h2>
      <ul class="mt-3 flex flex-col gap-2">
        <li v-for="(r, i) in warnings" :key="r.code" class="kc-rise" :class="{ 'is-in': ready }" :style="{ transitionDelay: `${i * 200}ms` }">
          <ReasonItem variant="warning" :label="r.label" :title="r.title" :text="r.text" />
        </li>
        <li
          v-for="(r, i) in positives"
          :key="r.code"
          class="kc-rise"
          :class="{ 'is-in': ready }"
          :style="{ transitionDelay: `${(warnings.length + i) * 200}ms` }"
        >
          <ReasonItem variant="positive" :label="r.label" :title="r.title" />
        </li>
      </ul>

      <details class="mt-3 rounded-md bg-surface-muted p-3 text-sm">
        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between font-semibold">
          Lihat semua jawaban <ChevronDown :size="18" aria-hidden="true" />
        </summary>
        <dl class="flex flex-col gap-2 pt-2">
          <div v-for="a in result.answers" :key="a.code">
            <dt class="text-text-muted">{{ a.question }}</dt>
            <dd class="font-semibold">{{ a.option }}</dd>
          </div>
        </dl>
      </details>

      <BaseCard v-if="result.recommended_modules.length" variant="muted" class="mt-3 text-sm">
        <p class="font-semibold">Modul yang disarankan</p>
        <ul class="mt-1">
          <li v-for="m in result.recommended_modules" :key="m.slug">
            <RouterLink :to="`/edukasi/${m.slug}`" class="inline-flex min-h-11 items-center gap-2 text-primary underline underline-offset-2">
              <BookOpen :size="16" aria-hidden="true" />{{ m.title }}
            </RouterLink>
          </li>
        </ul>
      </BaseCard>

      <div class="mt-4 flex flex-col gap-2 sm:flex-row">
        <BaseButton size="lg" block to="/edukasi">{{ level.action }}</BaseButton>
        <BaseButton size="lg" variant="secondary" block to="/surat-komplain">Sudah terlanjur bayar?</BaseButton>
      </div>
      <BaseButton variant="ghost" block to="/cek-toko" class="mt-2">Cek toko lain</BaseButton>
    </section>
  </div>
</template>

<style scoped>
.kc-rise { opacity: 0; transform: translateY(10px); transition: opacity var(--dur-enter) var(--ease-enter), transform var(--dur-enter) var(--ease-enter); }
.kc-rise.is-in { opacity: 1; transform: none; }
@media (prefers-reduced-motion: reduce) { .kc-rise { opacity: 1; transform: none; } }
</style>
