<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, ArrowRight } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import EmptyState from '@/components/EmptyState.vue'
import OptionGroup from '@/components/OptionGroup.vue'
import Skeleton from '@/components/Skeleton.vue'
import StepProgress from '@/components/StepProgress.vue'
import { createAssessment, getCategories, getIndicators, getPlatforms } from '@/api/riskScorer'
import { useCekTokoDraft } from '@/composables/useCekTokoDraft'
import { useToast } from '@/composables/useToast'

const route = useRoute()
const router = useRouter()
const { show } = useToast()
const { draft, reset } = useCekTokoDraft()

const status = ref('loading') // loading | ready | error | maintenance
const platforms = ref([])
const categories = ref([])
const indicators = ref([])
const busy = ref(false)
const heading = ref(null)

const total = computed(() => indicators.value.length + 1) // step 0 = about the store
const step = computed(() => {
  const n = Number.parseInt(route.query.langkah, 10)
  return Number.isInteger(n) && n >= 0 && n < total.value ? n : 0
})
const indicator = computed(() => indicators.value[step.value - 1] ?? null)
const isLast = computed(() => step.value === total.value - 1)

const toOptions = (rows, key = 'name') => rows.map((r) => ({ value: r.id, label: r[key] }))

const stepDone = (s) =>
  s === 0 ? !!(draft.value.platform_id && draft.value.product_category_id) : !!draft.value.answers[indicators.value[s - 1]?.id]
const canContinue = computed(() => stepDone(step.value))

async function load() {
  status.value = 'loading'
  try {
    ;[platforms.value, categories.value, indicators.value] = await Promise.all([getPlatforms(), getCategories(), getIndicators()])
    status.value = 'ready'
  } catch (err) {
    status.value = 'error'
    show({ type: 'error', message: err?.message ?? 'Gagal memuat pertanyaan.' })
  }
}
onMounted(load)

// Each step is its own history entry, so the browser Back button returns to the previous question.
const goTo = (s) => router.push({ query: { ...route.query, langkah: s } })

// "Sebelumnya" must behave like browser Back: step back through history, never push a new entry.
function goBack() {
  const back = router.options.history.state.back
  const backStep = back ? Number.parseInt(router.resolve(back).query.langkah ?? '0', 10) : null
  if (backStep === step.value - 1 && router.resolve(back).path === route.path) router.back()
  else router.replace({ query: { ...route.query, langkah: step.value - 1 } })
}

const dir = ref(1)
watch(step, (to, from) => (dir.value = to >= from ? 1 : -1), { flush: 'sync' })
watch(step, async () => {
  await nextTick()
  heading.value?.focus()
})

async function submit() {
  const missing = Array.from({ length: total.value }, (_, s) => s).find((s) => !stepDone(s))
  if (missing !== undefined) {
    show({ type: 'info', message: 'Masih ada pertanyaan yang belum dijawab.' })
    return goTo(missing)
  }

  busy.value = true
  try {
    const result = await createAssessment({
      platform_id: draft.value.platform_id,
      product_category_id: draft.value.product_category_id,
      store_name: draft.value.store_name.trim() || null,
      answers: indicators.value.map((i) => ({ risk_indicator_id: i.id, indicator_option_id: draft.value.answers[i.id] })),
    })
    reset()
    router.push(`/cek-toko/hasil/${result.uuid}`)
  } catch (err) {
    if (err?.code === 'WEIGHTS_SUM_INVALID') status.value = 'maintenance'
    else {
      show({ type: 'error', message: err?.message ?? 'Terjadi kesalahan di server.' })
      if (err?.status === 422) goTo(0)
    }
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="mx-auto w-full max-w-[640px]">
    <div v-if="status === 'loading'" class="flex flex-col gap-4">
      <Skeleton shape="line" />
      <Skeleton shape="card" />
    </div>

    <EmptyState v-else-if="status === 'maintenance'" mood="confused" title="Penilaian sedang dalam perbaikan." description="Admin sedang memperbarui bobot penilaian. Coba lagi beberapa saat lagi." />

    <div v-else-if="status === 'error'" class="flex flex-col items-center">
      <EmptyState mood="confused" title="Pertanyaan gagal dimuat." description="Periksa koneksi kamu, lalu coba lagi." />
      <BaseButton @click="load">Coba lagi</BaseButton>
    </div>

    <form v-else class="flex flex-col gap-6" novalidate @submit.prevent="isLast ? submit() : goTo(step + 1)">
      <StepProgress :current="step + 1" :total="total" />

      <section v-if="step === 0" :key="0" class="step-in flex flex-col gap-5" :style="{ '--dir': dir }" aria-labelledby="cek-heading">
        <div>
          <h1 id="cek-heading" ref="heading" tabindex="-1" class="text-2xl font-extrabold outline-none lg:text-[32px] lg:leading-10">Tentang toko</h1>
          <p class="mt-1 text-text-muted">Jawab beberapa pertanyaan singkat, lalu lihat seberapa berisiko toko ini.</p>
        </div>
        <div>
          <p id="cek-platform" class="mb-2 text-sm font-semibold">Di mana toko ini berjualan?</p>
          <OptionGroup v-model="draft.platform_id" name="platform" label="Di mana toko ini berjualan?" :options="toOptions(platforms)" />
        </div>
        <div>
          <p class="mb-2 text-sm font-semibold">Kategori produk</p>
          <OptionGroup v-model="draft.product_category_id" name="category" label="Kategori produk" :options="toOptions(categories)" />
        </div>
        <BaseInput id="cek-store" v-model="draft.store_name" label="Nama toko" hint="Tidak wajib. Tidak akan ditampilkan ke publik." maxlength="150" autocomplete="off" />
      </section>

      <section v-else-if="indicator" :key="step" class="step-in flex flex-col gap-4" :style="{ '--dir': dir }" aria-labelledby="cek-heading">
        <div>
          <p class="text-sm font-semibold text-primary">Pertanyaan {{ step }} dari {{ total - 1 }}</p>
          <h1 id="cek-heading" ref="heading" tabindex="-1" class="mt-1 text-2xl font-extrabold outline-none lg:text-[32px] lg:leading-10">{{ indicator.question }}</h1>
          <p v-if="indicator.description" class="mt-2 text-text-muted">{{ indicator.description }}</p>
        </div>
        <OptionGroup
          v-model="draft.answers[indicator.id]"
          :name="indicator.code"
          :label="indicator.question"
          :options="toOptions(indicator.options, 'label')"
        />
      </section>

      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
        <BaseButton v-if="step > 0" variant="secondary" size="lg" type="button" @click="goBack">
          <ArrowLeft :size="18" aria-hidden="true" />Sebelumnya
        </BaseButton>
        <span v-else />
        <BaseButton v-if="isLast" type="submit" size="lg" :loading="busy" :disabled="!canContinue">Lihat hasil</BaseButton>
        <BaseButton v-else type="submit" size="lg" :disabled="!canContinue">Berikutnya<ArrowRight :size="18" aria-hidden="true" /></BaseButton>
      </div>
    </form>
  </div>
</template>
