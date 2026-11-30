<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { CircleAlert, Trash2 } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseCheckbox from '@/components/BaseCheckbox.vue'
import BaseInput from '@/components/BaseInput.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import Skeleton from '@/components/Skeleton.vue'
import { createAdminTemplate, deleteAdminTemplate, getAdminTemplates, updateAdminTemplate } from '@/api/complaints'
import { detectPlaceholders, TARGET_LABELS } from '@/composables/placeholderFields'
import { useToast } from '@/composables/useToast'

const route = useRoute()
const router = useRouter()
const { show } = useToast()
const id = computed(() => route.params.id ?? null)
const form = reactive({ name: '', target: 'penjual', body: '', legal_basis: '', is_active: true })
const errors = ref({})
const busy = ref(false)
const confirming = ref(false)
const loading = ref(!!id.value)
const summary = ref(null)
const fieldIds = { name: 'template-name', target: 'template-target', body: 'template-body', legal_basis: 'template-legal' }
const err = (f) => errors.value[f]?.[0] ?? ''
const detected = computed(() => detectPlaceholders(form.body))
const invalidList = computed(() => detected.value.invalid.map((n) => `{{${n}}}`).join(', '))

onMounted(async () => {
  if (!id.value) return
  try {
    // shortcut: no GET /admin/complaint-templates/{id}; the template set is small, the first 50 cover it.
    const list = await getAdminTemplates({ per_page: 50 })
    const t = list.data.find((x) => String(x.id) === String(id.value))
    if (!t) throw new Error('Template tidak ditemukan.')
    Object.assign(form, { name: t.name, target: t.target, body: t.body, legal_basis: t.legal_basis ?? '', is_active: t.is_active })
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Template gagal dimuat.' })
  } finally {
    loading.value = false
  }
})

// Same rules as the API, checked here first so the admin gets the message without a round trip.
function clientErrors() {
  const e = {}
  if (!form.name.trim()) e.name = ['Nama template wajib diisi.']
  if (!form.body.trim()) e.body = ['Isi surat wajib diisi.']
  else if (detected.value.invalid.length) e.body = [`Nama isian tidak valid: ${invalidList.value}. Pakai huruf kecil dan garis bawah, maksimal 40 karakter.`]
  else if (!detected.value.valid.length) e.body = ['Isi surat butuh minimal satu isian, misalnya {{nama_pengirim}}.']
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
  const body = { ...form, name: form.name.trim(), legal_basis: form.legal_basis.trim() || null }
  try {
    if (id.value) await updateAdminTemplate(id.value, body)
    else await createAdminTemplate(body)
    show({ type: 'success', message: 'Template tersimpan.' })
    router.push('/admin/template-surat')
  } catch (ex) {
    if (ex?.status === 422) await showErrors(ex.errors ?? {})
    else show({ type: 'error', message: ex?.message ?? 'Template gagal disimpan.' })
  } finally {
    busy.value = false
  }
}

async function remove() {
  busy.value = true
  try {
    await deleteAdminTemplate(id.value)
    show({ type: 'success', message: 'Template dihapus.' })
    router.push('/admin/template-surat')
  } catch (ex) {
    show({ type: 'error', message: ex?.message ?? 'Template gagal dihapus.' })
  } finally {
    busy.value = false
  }
}

const textarea = 'rounded-md border bg-surface px-3 py-2 text-text'
</script>

<template>
  <div class="flex max-w-[880px] flex-col gap-6">
    <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">{{ id ? 'Ubah template' : 'Template baru' }}</h1>
    <p class="text-sm text-text-muted">Tulis isian sebagai <code v-pre>{{nama_isian}}</code> (huruf kecil dan garis bawah). Isian yang tidak dikenal form tetap muncul di langkah terakhir dengan label dari namanya.</p>

    <Skeleton v-if="loading" shape="card" />

    <form v-else class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <FormErrorSummary ref="summary" :errors="errors" :field-ids="fieldIds" />

      <div class="grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <BaseInput id="template-name" v-model="form.name" label="Nama template" maxlength="100" :error="err('name')" />
        <div class="flex flex-col gap-1.5">
          <label for="template-target" class="text-sm font-semibold">Tujuan surat</label>
          <select id="template-target" v-model="form.target" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text">
            <option v-for="(label, value) in TARGET_LABELS" :key="value" :value="value">{{ label }}</option>
          </select>
        </div>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="template-body" class="text-sm font-semibold">Isi surat</label>
        <textarea
          id="template-body"
          v-model="form.body"
          rows="16"
          spellcheck="false"
          :aria-invalid="err('body') ? 'true' : undefined"
          :aria-describedby="['template-detected', err('body') && 'template-body-error'].filter(Boolean).join(' ')"
          :class="[textarea, 'font-mono text-sm', err('body') ? 'border-error' : 'border-border']"
        />
        <p v-if="err('body')" id="template-body-error" class="flex items-start gap-1.5 text-[13px] font-semibold text-error">
          <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ err('body') }}
        </p>
        <div id="template-detected" data-detected class="flex flex-col gap-1 text-sm">
          <p class="font-semibold">Isian terdeteksi ({{ detected.valid.length }})</p>
          <ul v-if="detected.valid.length" class="flex flex-wrap gap-1.5">
            <li v-for="n in detected.valid" :key="n" class="rounded-sm bg-surface-muted px-2 py-0.5 font-mono text-[13px]">{{ n }}</li>
          </ul>
          <p v-else class="text-text-muted">Belum ada.</p>
          <p v-if="detected.invalid.length" class="text-error">Tidak valid: {{ invalidList }}</p>
        </div>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="template-legal" class="text-sm font-semibold">Rujukan pasal</label>
        <textarea id="template-legal" v-model="form.legal_basis" rows="2" maxlength="2000" :class="[textarea, 'border-border']" />
      </div>

      <BaseCheckbox id="template-active" v-model="form.is_active">Aktif (bisa dipilih pengguna)</BaseCheckbox>

      <div class="flex flex-wrap items-center gap-2">
        <BaseButton type="submit" size="lg" :loading="busy">Simpan template</BaseButton>
        <BaseButton type="button" variant="ghost" to="/admin/template-surat">Batal</BaseButton>
        <template v-if="id">
          <div v-if="confirming" role="alert" class="flex flex-wrap items-center gap-2 rounded-md bg-surface-muted p-3 text-sm">
            <span>Hapus template ini? Draf pengguna yang memakainya tetap bisa dibuka.</span>
            <BaseButton type="button" variant="danger" :loading="busy" @click="remove">Ya, hapus</BaseButton>
            <BaseButton type="button" variant="ghost" @click="confirming = false">Batal</BaseButton>
          </div>
          <BaseButton v-else type="button" variant="danger-ghost" @click="confirming = true"><Trash2 :size="16" aria-hidden="true" />Hapus</BaseButton>
        </template>
      </div>
    </form>
  </div>
</template>
