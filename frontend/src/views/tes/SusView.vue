<script setup>
import { computed, ref } from 'vue'
import BaseButton from '@/components/BaseButton.vue'
import LikertGroup from '@/components/LikertGroup.vue'
import { submitSus } from '@/api/evaluation'
import { useProgressStore } from '@/stores/progress'
import { useToast } from '@/composables/useToast'

// Standard 10-item SUS, Indonesian wording (draft: team to check against a validated translation).
const STATEMENTS = [
  'Saya rasa saya akan sering memakai sistem ini.',
  'Sistem ini terlalu rumit.',
  'Sistem ini mudah digunakan.',
  'Saya butuh bantuan orang lain untuk bisa memakai sistem ini.',
  'Fitur-fitur sistem ini terhubung dengan baik.',
  'Ada terlalu banyak hal yang tidak konsisten di sistem ini.',
  'Kebanyakan orang akan cepat belajar memakai sistem ini.',
  'Sistem ini merepotkan untuk dipakai.',
  'Saya merasa yakin saat memakai sistem ini.',
  'Saya perlu belajar banyak hal dulu sebelum bisa memakai sistem ini.',
]

const { show } = useToast()
const progressStore = useProgressStore()
const values = ref(Array(10).fill(null))
const busy = ref(false)
const score = ref(null)
const answered = computed(() => values.value.filter(Boolean).length)

function set(i, v) {
  const next = [...values.value]
  next[i] = v
  values.value = next
}

async function submit() {
  if (answered.value < 10 || busy.value) return
  busy.value = true
  try {
    const body = Object.fromEntries(values.value.map((v, i) => [`q${i + 1}`, v]))
    score.value = (await submitSus(body)).sus_score
    progressStore.refresh()
    show({ type: 'success', message: 'Terima kasih! Kuesioner terkirim.' })
  } catch (err) {
    show({ type: 'error', message: err?.message ?? 'Kuesioner gagal dikirim.' })
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-[720px] flex-col gap-6">
    <div>
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Kuesioner kepuasan</h1>
      <p class="mt-1 text-text-muted">Pilih 1 (sangat tidak setuju) sampai 5 (sangat setuju) untuk setiap pernyataan. Tidak ada jawaban benar atau salah.</p>
    </div>

    <div v-if="score !== null" role="status" class="rounded-lg bg-surface-muted p-6 text-center">
      <p class="font-semibold">Skor SUS kamu</p>
      <p class="text-4xl font-extrabold">{{ score }}</p>
      <BaseButton to="/akun" variant="secondary" class="mt-4">Kembali ke Akun</BaseButton>
    </div>

    <form v-else class="flex flex-col gap-6" novalidate @submit.prevent="submit">
      <fieldset v-for="(s, i) in STATEMENTS" :key="i" class="flex flex-col gap-2">
        <legend class="mb-2 font-semibold">{{ i + 1 }}. {{ s }}</legend>
        <LikertGroup :model-value="values[i]" :label="`${i + 1}. ${s}`" :name="`q${i + 1}`" @update:model-value="set(i, $event)" />
      </fieldset>
      <p role="status" class="text-sm font-semibold text-text-muted">{{ answered }} dari 10 dijawab</p>
      <BaseButton type="submit" size="lg" :loading="busy" :disabled="answered < 10">Kirim kuesioner</BaseButton>
    </form>
  </div>
</template>
