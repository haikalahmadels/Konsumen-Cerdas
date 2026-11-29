<script setup>
import { ref } from 'vue'
import { Download } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseCheckbox from '@/components/BaseCheckbox.vue'
import BaseInput from '@/components/BaseInput.vue'
import { downloadEvaluationCsv, downloadItemsCsv } from '@/api/adminQuestions'
import { useToast } from '@/composables/useToast'

const { show } = useToast()
const completedOnly = ref(true)
const busy = ref(false)
const itemsType = ref('pre')
const itemsFrom = ref('')
const itemsTo = ref('')
const itemsBusy = ref(false)

async function save(request, state) {
  state.value = true
  try {
    const { blob, filename } = await request()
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
    state.value = false
  }
}

const download = () => save(() => downloadEvaluationCsv(completedOnly.value), busy)
const downloadItems = () =>
  save(() => downloadItemsCsv({ type: itemsType.value, from: itemsFrom.value || undefined, to: itemsTo.value || undefined }), itemsBusy)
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

    <section class="flex flex-col gap-4 border-t border-border pt-6" aria-labelledby="items-heading">
      <div>
        <h2 id="items-heading" class="text-lg font-bold">Jawaban per butir</h2>
        <p class="mt-1 text-sm text-text-muted">
          Satu baris per peserta, satu kolom per soal (1 benar, 0 salah) untuk uji validitas butir dan KR-20 dengan <code>research/instrumen.py</code>.
          Isi rentang tanggal untuk memisahkan data uji coba dari data penelitian.
        </p>
      </div>
      <div class="grid gap-4 sm:grid-cols-3">
        <div class="flex flex-col gap-1.5">
          <label for="items-type" class="text-sm font-semibold">Tes</label>
          <select id="items-type" v-model="itemsType" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text">
            <option value="pre">Pre-test</option>
            <option value="post">Post-test</option>
          </select>
        </div>
        <BaseInput id="items-from" v-model="itemsFrom" type="date" label="Dari tanggal" />
        <BaseInput id="items-to" v-model="itemsTo" type="date" label="Sampai tanggal" />
      </div>
      <BaseButton variant="secondary" class="self-start" :loading="itemsBusy" @click="downloadItems"><Download :size="18" aria-hidden="true" />Unduh jawaban per butir</BaseButton>
    </section>
  </div>
</template>
