<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { CircleAlert, Trash2 } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseCheckbox from '@/components/BaseCheckbox.vue'
import BaseInput from '@/components/BaseInput.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import Skeleton from '@/components/Skeleton.vue'
import { createReview, deleteReview, getAdminReviews, updateReview } from '@/api/adminReviews'
import { getAdminModules } from '@/api/adminModules'
import { useToast } from '@/composables/useToast'

const route = useRoute()
const router = useRouter()
const { show } = useToast()
const id = computed(() => route.params.id ?? null)
const form = reactive({ reviewer_name: '', product_name: '', rating: 5, review_text: '', posted_label: '', is_fake: true, red_flags: [], explanation: '', edu_module_id: null, is_active: true })
const flagOptions = ref([])
const modules = ref([])
const inUse = ref(false)
const errors = ref({})
const busy = ref(false)
const confirming = ref(false)
const loading = ref(true)
const summary = ref(null)
const fieldIds = { reviewer_name: 'ulasan-reviewer', product_name: 'ulasan-product', rating: 'ulasan-rating', review_text: 'ulasan-text', red_flags: 'ulasan-flags', explanation: 'ulasan-explanation' }
const err = (f) => errors.value[f]?.[0] ?? ''

onMounted(async () => {
  try {
    // shortcut: no GET /admin/review-cases/{id}; the bank is small (~30), so the first 50 cover it.
    const [list, mods] = await Promise.all([getAdminReviews({ per_page: 50 }), getAdminModules({ per_page: 50 })])
    flagOptions.value = list.meta.red_flag_options
    modules.value = mods.data
    if (id.value) {
      const r = list.data.find((x) => String(x.id) === String(id.value))
      if (!r) throw new Error('Ulasan tidak ditemukan.')
      Object.assign(form, { ...r, posted_label: r.posted_label ?? '', red_flags: r.red_flags ?? [] })
      inUse.value = r.in_use
    }
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Ulasan gagal dimuat.' })
  } finally {
    loading.value = false
  }
})

// Same rules as the API, checked here first so the admin gets the message without a round trip.
function clientErrors() {
  const e = {}
  if (!form.reviewer_name.trim()) e.reviewer_name = ['Nama pengulas wajib diisi.']
  if (!form.product_name.trim()) e.product_name = ['Nama produk wajib diisi.']
  const rating = Number(form.rating)
  if (!Number.isInteger(rating) || rating < 1 || rating > 5) e.rating = ['Rating harus 1 sampai 5.']
  if (!form.review_text.trim()) e.review_text = ['Teks ulasan wajib diisi.']
  if (form.is_fake && !form.red_flags.length) e.red_flags = ['Ulasan palsu butuh minimal satu red flag.']
  if (!form.explanation.trim()) e.explanation = ['Penjelasan wajib diisi.']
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
  const body = {
    ...form,
    rating: Number(form.rating),
    posted_label: form.posted_label.trim() || null,
    red_flags: form.is_fake ? form.red_flags : [],
  }
  delete body.id
  delete body.in_use
  try {
    if (id.value) await updateReview(id.value, body)
    else await createReview(body)
    show({ type: 'success', message: 'Ulasan tersimpan.' })
    router.push('/admin/ulasan')
  } catch (ex) {
    if (ex?.status === 422) await showErrors(ex.errors ?? {})
    else show({ type: 'error', message: ex?.message ?? 'Ulasan gagal disimpan.' })
  } finally {
    busy.value = false
  }
}

async function remove() {
  busy.value = true
  try {
    await deleteReview(id.value)
    show({ type: 'success', message: 'Ulasan dihapus.' })
    router.push('/admin/ulasan')
  } catch (ex) {
    show({ type: 'error', message: ex?.message ?? 'Ulasan gagal dihapus.' })
  } finally {
    busy.value = false
  }
}

const textarea = 'rounded-md border bg-surface px-3 py-2 text-text disabled:opacity-60'
</script>

<template>
  <div class="flex max-w-[880px] flex-col gap-6">
    <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">{{ id ? 'Ubah ulasan' : 'Ulasan baru' }}</h1>
    <p v-if="inUse" role="note" class="rounded-md bg-surface-muted p-3 text-sm">
      Ulasan ini sudah dijawab peserta, jadi isinya dikunci supaya hasil sesi lama tetap benar. Kamu masih bisa mengubah
      penjelasan atau menonaktifkannya. Untuk mengganti isi, nonaktifkan ulasan ini lalu buat ulasan baru.
    </p>
    <p v-else class="text-sm text-text-muted">Gunakan nama pengulas, produk, dan toko fiktif. Jangan menyalin ulasan asli dari marketplace.</p>

    <Skeleton v-if="loading" shape="card" />

    <form v-else class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <FormErrorSummary ref="summary" :errors="errors" :field-ids="fieldIds" />

      <div class="grid gap-4 md:grid-cols-2">
        <BaseInput id="ulasan-reviewer" v-model="form.reviewer_name" label="Nama pengulas (fiktif)" :error="err('reviewer_name')" :disabled="inUse" />
        <BaseInput id="ulasan-product" v-model="form.product_name" label="Nama produk (fiktif)" :error="err('product_name')" :disabled="inUse" />
        <BaseInput id="ulasan-rating" v-model="form.rating" label="Rating (1–5)" inputmode="numeric" :error="err('rating')" :disabled="inUse" />
        <BaseInput id="ulasan-posted" v-model="form.posted_label" label="Label waktu (opsional)" hint="Misalnya &quot;2 hari lalu&quot;" :disabled="inUse" />
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="ulasan-text" class="text-sm font-semibold">Teks ulasan</label>
        <textarea
          id="ulasan-text"
          v-model="form.review_text"
          rows="3"
          :disabled="inUse"
          :aria-invalid="err('review_text') ? 'true' : undefined"
          :aria-describedby="err('review_text') ? 'ulasan-text-error' : undefined"
          :class="[textarea, err('review_text') ? 'border-error' : 'border-border']"
        />
        <p v-if="err('review_text')" id="ulasan-text-error" class="flex items-start gap-1.5 text-[13px] font-semibold text-error">
          <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ err('review_text') }}
        </p>
      </div>

      <fieldset class="flex flex-col gap-2" :disabled="inUse">
        <legend class="mb-1 text-sm font-semibold">Kunci jawaban</legend>
        <div class="flex gap-4">
          <label class="inline-flex min-h-11 items-center gap-2"><input v-model="form.is_fake" type="radio" name="ulasan-fake" :value="true" class="size-5 accent-[var(--primary)]" />Palsu</label>
          <label class="inline-flex min-h-11 items-center gap-2"><input v-model="form.is_fake" type="radio" name="ulasan-fake" :value="false" class="size-5 accent-[var(--primary)]" />Asli</label>
        </div>
      </fieldset>

      <fieldset v-if="form.is_fake" id="ulasan-flags" class="flex flex-col gap-2" :disabled="inUse">
        <legend class="mb-1 text-sm font-semibold">Red flag yang diajarkan</legend>
        <div class="grid gap-1 md:grid-cols-2">
          <label v-for="f in flagOptions" :key="f.tag" :for="`ulasan-flag-${f.tag}`" class="inline-flex min-h-11 items-center gap-2 text-sm">
            <input :id="`ulasan-flag-${f.tag}`" v-model="form.red_flags" type="checkbox" :value="f.tag" class="size-5 accent-[var(--primary)]" />{{ f.label }}
          </label>
        </div>
        <p v-if="err('red_flags')" role="alert" class="flex items-start gap-1.5 text-[13px] font-semibold text-error">
          <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ err('red_flags') }}
        </p>
      </fieldset>

      <div class="flex flex-col gap-1.5">
        <label for="ulasan-explanation" class="text-sm font-semibold">Penjelasan setelah menjawab</label>
        <textarea
          id="ulasan-explanation"
          v-model="form.explanation"
          rows="3"
          :aria-invalid="err('explanation') ? 'true' : undefined"
          :aria-describedby="err('explanation') ? 'ulasan-explanation-error' : undefined"
          :class="[textarea, err('explanation') ? 'border-error' : 'border-border']"
        />
        <p v-if="err('explanation')" id="ulasan-explanation-error" class="flex items-start gap-1.5 text-[13px] font-semibold text-error">
          <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ err('explanation') }}
        </p>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="ulasan-module" class="text-sm font-semibold">Modul rekomendasi</label>
        <select id="ulasan-module" v-model="form.edu_module_id" :disabled="inUse" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text disabled:opacity-60">
          <option :value="null">Tidak ada</option>
          <option v-for="m in modules" :key="m.id" :value="m.id">{{ m.title }}</option>
        </select>
      </div>

      <BaseCheckbox id="ulasan-active" v-model="form.is_active">Aktif (dipakai di sesi berikutnya)</BaseCheckbox>

      <div class="flex flex-wrap items-center gap-2">
        <BaseButton type="submit" size="lg" :loading="busy">Simpan ulasan</BaseButton>
        <BaseButton type="button" variant="ghost" to="/admin/ulasan">Batal</BaseButton>
        <template v-if="id && !inUse">
          <div v-if="confirming" role="alert" class="flex flex-wrap items-center gap-2 rounded-md bg-surface-muted p-3 text-sm">
            <span>Hapus ulasan ini?</span>
            <BaseButton type="button" variant="danger" :loading="busy" @click="remove">Ya, hapus</BaseButton>
            <BaseButton type="button" variant="ghost" @click="confirming = false">Batal</BaseButton>
          </div>
          <BaseButton v-else type="button" variant="danger-ghost" @click="confirming = true"><Trash2 :size="16" aria-hidden="true" />Hapus</BaseButton>
        </template>
      </div>
    </form>
  </div>
</template>
