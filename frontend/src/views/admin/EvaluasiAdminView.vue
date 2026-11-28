<script setup>
import { ref } from 'vue'
import { Download } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseCheckbox from '@/components/BaseCheckbox.vue'
import { downloadEvaluationCsv } from '@/api/adminQuestions'
import { useToast } from '@/composables/useToast'

const { show } = useToast()
const completedOnly = ref(true)
const busy = ref(false)

async function download() {
  busy.value = true
  try {
    const { blob, filename } = await downloadEvaluationCsv(completedOnly.value)
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = filename
    a.click()
    URL.revokeObjectURL(url)
    show({ type: 'success', message: `${filename} diunduh.` })
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'CSV gagal diunduh.' })
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="flex max-w-[720px] flex-col gap-6">
    <div>
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Data evaluasi</h1>
      <p class="mt-1 text-text-muted">
        Unduh skor pre-test, post-test, N-gain, SUS, dan skor per kompetensi untuk dianalisis di SPSS atau Excel. File hanya berisi nomor pengguna, tanpa nama atau email.
      </p>
    </div>
    <BaseCheckbox id="eval-completed" v-model="completedOnly">Hanya peserta yang sudah mengerjakan post-test</BaseCheckbox>
    <BaseButton size="lg" class="self-start" :loading="busy" @click="download"><Download :size="18" aria-hidden="true" />Unduh CSV</BaseButton>
  </div>
</template>
