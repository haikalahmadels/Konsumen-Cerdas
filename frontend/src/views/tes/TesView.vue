<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, ArrowRight } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import EvaluationChecklist from '@/components/EvaluationChecklist.vue'
import KikoMascot from '@/components/KikoMascot.vue'
import OptionGroup from '@/components/OptionGroup.vue'
import StepProgress from '@/components/StepProgress.vue'
import { startTest, submitTest } from '@/api/evaluation'
import { useProgressStore } from '@/stores/progress'
import { useToast } from '@/composables/useToast'

const LETTERS = ['A', 'B', 'C', 'D']
const route = useRoute()
const router = useRouter()
const progressStore = useProgressStore()
const { show } = useToast()

const type = computed(() => (route.params.type === 'post' ? 'post' : 'pre'))
const title = computed(() => (type.value === 'post' ? 'Post-test' : 'Pre-test'))
const stage = ref('intro') // intro | questions | locked | error
const attempt = ref(null)
const answers = ref({}) // { [questionId]: optionId }, mirrored to sessionStorage
const busy = ref(false)
const heading = ref(null)

const storageKey = () => `kc-test-${attempt.value.attempt_id}`
const questions = computed(() => attempt.value?.questions ?? [])
const index = computed(() => {
  const n = Number.parseInt(route.query.soal, 10)
  return Number.isInteger(n) && n >= 0 && n < questions.value.length ? n : 0
})
const question = computed(() => questions.value[index.value])
const isLast = computed(() => index.value === questions.value.length - 1)
const unanswered = computed(() => questions.value.map((q, i) => (answers.value[q.id] ? null : i + 1)).filter(Boolean))
const options = computed(() => (question.value?.options ?? []).map((o, i) => ({ value: o.id, label: `${LETTERS[i]}. ${o.option_text}` })))

function persist() {
  try {
    sessionStorage.setItem(storageKey(), JSON.stringify(answers.value))
  } catch {
    // storage blocked: answers live until the tab closes
  }
}
function restore() {
  try {
    answers.value = JSON.parse(sessionStorage.getItem(storageKey()) ?? '{}')
  } catch {
    answers.value = {}
  }
}
function choose(optionId) {
  answers.value = { ...answers.value, [question.value.id]: optionId }
  persist()
}

async function begin() {
  busy.value = true
  try {
    attempt.value = await startTest(type.value)
    restore()
    stage.value = 'questions'
    if (route.query.soal === undefined) router.replace({ query: { ...route.query, soal: 0 } })
  } catch (err) {
    if (err?.code === 'TEST_ALREADY_SUBMITTED') return router.push('/tes/hasil')
    if (err?.code === 'POSTTEST_LOCKED' || err?.code === 'PRETEST_REQUIRED') {
      await progressStore.refresh()
      stage.value = 'locked'
      return
    }
    show({ type: 'error', message: err?.message ?? 'Tes gagal dimulai.' })
  } finally {
    busy.value = false
  }
}

// Each question is a history entry so the browser Back button returns to the previous one.
const goTo = (i) => router.push({ query: { ...route.query, soal: i } })
function goBack() {
  const back = router.options.history.state.back
  const backIndex = back ? Number.parseInt(router.resolve(back).query.soal ?? '-1', 10) : null
  if (backIndex === index.value - 1 && router.resolve(back).path === route.path) router.back()
  else router.replace({ query: { ...route.query, soal: index.value - 1 } })
}

watch(index, async () => {
  await nextTick()
  heading.value?.focus()
})

async function submit() {
  if (unanswered.value.length || busy.value) return
  busy.value = true
  try {
    await submitTest(
      attempt.value.attempt_id,
      questions.value.map((q) => ({ question_id: q.id, question_option_id: answers.value[q.id] })),
    )
    try {
      sessionStorage.removeItem(storageKey())
    } catch {
      // nothing stored
    }
    progressStore.refresh()
    show({ type: 'success', message: `${title.value} terkumpul.` })
    router.push('/tes/hasil')
  } catch (err) {
    if (err?.code === 'TEST_ALREADY_SUBMITTED') return router.push('/tes/hasil')
    show({ type: 'error', message: err?.message ?? 'Jawaban gagal dikirim.' })
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="mx-auto w-full max-w-[640px]">
    <!-- Kiko only on the intro (DESIGN_SYSTEM §8.2: never while answering) -->
    <section v-if="stage === 'intro'" class="flex flex-col items-center gap-4 text-center">
      <KikoMascot mood="ready" :size="96" />
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">{{ title }}</h1>
      <p class="max-w-md text-text-muted">Santai, ini bukan ujian. Jawab sesuai yang kamu tahu. Ada 18 soal pilihan ganda berbasis contoh kasus, satu soal per layar.</p>
      <BaseButton size="lg" :loading="busy" @click="begin">Mulai</BaseButton>
    </section>

    <section v-else-if="stage === 'locked'" class="flex flex-col gap-4">
      <h1 class="text-2xl font-extrabold">{{ title }} belum terbuka</h1>
      <EvaluationChecklist v-if="progressStore.progress" :progress="progressStore.progress" />
    </section>

    <form v-else-if="stage === 'questions' && question" class="flex flex-col gap-6" novalidate @submit.prevent="isLast ? submit() : goTo(index + 1)">
      <StepProgress :current="index + 1" :total="questions.length" />
      <div v-if="question.case_content" class="rounded-md bg-surface-muted p-4 text-sm">
        <p class="mb-1 font-semibold">Kasus</p>
        <p>{{ question.case_content }}</p>
      </div>
      <h1 ref="heading" tabindex="-1" class="text-xl font-bold outline-none lg:text-2xl">{{ question.question_text }}</h1>
      <OptionGroup :model-value="answers[question.id] ?? null" :name="`soal-${question.id}`" :label="question.question_text" :options="options" @update:model-value="choose" />

      <p v-if="isLast && unanswered.length" role="status" class="text-sm font-semibold text-error">Belum dijawab: {{ unanswered.join(', ') }}</p>

      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
        <BaseButton v-if="index > 0" type="button" variant="secondary" size="lg" @click="goBack"><ArrowLeft :size="18" aria-hidden="true" />Sebelumnya</BaseButton>
        <span v-else />
        <BaseButton v-if="isLast" type="submit" size="lg" :loading="busy" :disabled="unanswered.length > 0">Kumpulkan jawaban</BaseButton>
        <BaseButton v-else type="submit" size="lg">Berikutnya<ArrowRight :size="18" aria-hidden="true" /></BaseButton>
      </div>
    </form>
  </div>
</template>
