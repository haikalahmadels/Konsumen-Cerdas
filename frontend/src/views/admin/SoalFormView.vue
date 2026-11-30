<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { CircleAlert, Trash2 } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseCheckbox from '@/components/BaseCheckbox.vue'
import BaseInput from '@/components/BaseInput.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import Skeleton from '@/components/Skeleton.vue'
import { createQuestion, deleteQuestion, getAdminQuestions, updateQuestion } from '@/api/adminQuestions'
import { useToast } from '@/composables/useToast'

const COMPETENCIES = [
  { value: 'toko_berisiko', label: 'Toko berisiko' },
  { value: 'ulasan_palsu', label: 'Ulasan palsu' },
  { value: 'hak_konsumen', label: 'Hak konsumen' },
  { value: 'langkah_komplain', label: 'Langkah komplain' },
]
const LABELS = ['A', 'B', 'C', 'D']

const route = useRoute()
const router = useRouter()
const { show } = useToast()
const id = computed(() => route.params.id ?? null)
const form = reactive({ competency: 'toko_berisiko', case_content: '', question_text: '', explanation: '', is_active: true })
const options = reactive(Object.fromEntries(LABELS.map((l) => [l, ''])))
const correct = ref('')
const errors = ref({})
const busy = ref(false)
const confirming = ref(false)
const loading = ref(!!id.value)
const summary = ref(null)
const fieldIds = { question_text: 'soal-question', options: 'soal-option-A', competency: 'soal-competency' }
const err = (f) => errors.value[f]?.[0] ?? ''

onMounted(async () => {
  if (!id.value) return
  try {
    // shortcut: no GET /admin/questions/{id}; the bank is small (18 items), so the first 50 cover it.
    const res = await getAdminQuestions({ per_page: 50 })
    const q = res.data.find((x) => String(x.id) === String(id.value))
    if (!q) throw new Error('Soal tidak ditemukan.')
    Object.assign(form, { competency: q.competency, case_content: q.case_content ?? '', question_text: q.question_text, explanation: q.explanation ?? '', is_active: q.is_active })
    q.options.forEach((o) => (options[o.label] = o.option_text))
    correct.value = q.options.find((o) => o.is_correct)?.label ?? ''
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Soal gagal dimuat.' })
  } finally {
    loading.value = false
  }
})

// Same rules as the API, checked here first so the admin gets the message without a round trip.
function clientErrors() {
  const e = {}
  if (!form.question_text.trim()) e.question_text = ['Pertanyaan wajib diisi.']
  if (LABELS.some((l) => !options[l].trim())) e.options = ['Isi semua teks pilihan.']
  else if (!correct.value) e.options = ['Tandai tepat satu jawaban benar.']
  return e
}

async function showErrors(e) {
  errors.value = e
  await nextTick()
  summary.value?.focus()
}

async function save() {
  if (busy.value) return
  const e = clientErrors()
  if (Object.keys(e).length) return showErrors(e)
  busy.value = true
  const body = { ...form, options: LABELS.map((l) => ({ label: l, option_text: options[l], is_correct: l === correct.value })) }
  try {
    if (id.value) await updateQuestion(id.value, body)
    else await createQuestion(body)
    show({ type: 'success', message: 'Soal tersimpan.' })
    router.push('/admin/soal')
  } catch (ex) {
    if (ex?.status === 422) await showErrors(ex.errors ?? {})
    else show({ type: 'error', message: ex?.message ?? 'Soal gagal disimpan.' })
  } finally {
    busy.value = false
  }
}

async function remove() {
  busy.value = true
  try {
    await deleteQuestion(id.value)
    show({ type: 'success', message: 'Soal dihapus.' })
    router.push('/admin/soal')
  } catch (ex) {
    show({ type: 'error', message: ex?.message ?? 'Soal gagal dihapus.' })
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="flex max-w-[880px] flex-col gap-6">
    <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">{{ id ? 'Ubah soal' : 'Soal baru' }}</h1>
    <p class="text-sm text-text-muted">Mengubah soal saat evaluasi berjalan membuat pre-test dan post-test tidak sebanding. Ubah soal sebelum evaluasi dimulai.</p>

    <Skeleton v-if="loading" shape="card" />

    <form v-else class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <FormErrorSummary ref="summary" :errors="errors" :field-ids="fieldIds" />

      <div class="flex flex-col gap-1.5">
        <label for="soal-competency" class="text-sm font-semibold">Kompetensi</label>
        <select id="soal-competency" v-model="form.competency" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text">
          <option v-for="c in COMPETENCIES" :key="c.value" :value="c.value">{{ c.label }}</option>
        </select>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="soal-case" class="text-sm font-semibold">Studi kasus</label>
        <textarea id="soal-case" v-model="form.case_content" rows="3" class="rounded-md border border-border bg-surface px-3 py-2 text-text" />
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="soal-question" class="text-sm font-semibold">Pertanyaan</label>
        <textarea
          id="soal-question"
          v-model="form.question_text"
          rows="2"
          :aria-invalid="err('question_text') ? 'true' : undefined"
          :aria-describedby="err('question_text') ? 'soal-question-error' : undefined"
          class="rounded-md border bg-surface px-3 py-2 text-text"
          :class="err('question_text') ? 'border-error' : 'border-border'"
        />
        <p v-if="err('question_text')" id="soal-question-error" class="flex items-start gap-1.5 text-[13px] font-semibold text-error">
          <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ err('question_text') }}
        </p>
      </div>

      <fieldset class="flex flex-col gap-3">
        <legend class="mb-1 text-sm font-semibold">Pilihan jawaban (pilih satu yang benar)</legend>
        <div v-for="l in LABELS" :key="l" class="flex items-end gap-3">
          <div class="flex-1"><BaseInput :id="`soal-option-${l}`" v-model="options[l]" :label="`Pilihan ${l}`" /></div>
          <label :for="`soal-correct-${l}`" class="inline-flex min-h-11 items-center gap-2 text-sm">
            <input :id="`soal-correct-${l}`" v-model="correct" type="radio" name="soal-correct" :value="l" class="size-5 accent-[var(--primary)]" />Benar
          </label>
        </div>
        <p v-if="err('options')" id="soal-options-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-semibold text-error">
          <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ err('options') }}
        </p>
      </fieldset>

      <div class="flex flex-col gap-1.5">
        <label for="soal-explanation" class="text-sm font-semibold">Pembahasan</label>
        <textarea id="soal-explanation" v-model="form.explanation" rows="3" class="rounded-md border border-border bg-surface px-3 py-2 text-text" />
      </div>

      <BaseCheckbox id="soal-active" v-model="form.is_active">Aktif (dipakai di tes berikutnya)</BaseCheckbox>

      <div class="flex flex-wrap items-center gap-2">
        <BaseButton type="submit" size="lg" :loading="busy">Simpan soal</BaseButton>
        <BaseButton type="button" variant="ghost" to="/admin/soal">Batal</BaseButton>
        <template v-if="id">
          <div v-if="confirming" role="alert" class="flex flex-wrap items-center gap-2 rounded-md bg-surface-muted p-3 text-sm">
            <span>Hapus soal ini? Hasil tes lama tetap tersimpan.</span>
            <BaseButton type="button" variant="danger" :loading="busy" @click="remove">Ya, hapus</BaseButton>
            <BaseButton type="button" variant="ghost" @click="confirming = false">Batal</BaseButton>
          </div>
          <BaseButton v-else type="button" variant="danger-ghost" @click="confirming = true"><Trash2 :size="16" aria-hidden="true" />Hapus</BaseButton>
        </template>
      </div>
    </form>
  </div>
</template>
