<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { onBeforeRouteLeave, RouterLink, useRoute, useRouter } from 'vue-router'
import { ArrowLeft, ArrowRight, CircleAlert, Eye, EyeOff, Save } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import EmptyState from '@/components/EmptyState.vue'
import LetterPreview from '@/components/LetterPreview.vue'
import OptionGroup from '@/components/OptionGroup.vue'
import Skeleton from '@/components/Skeleton.vue'
import StepProgress from '@/components/StepProgress.vue'
import { createDraft, downloadLetterPdf, getDraft, getTemplates, previewLetter, updateDraft } from '@/api/complaints'
import { fieldFor } from '@/composables/placeholderFields'
import { useToast } from '@/composables/useToast'
import { useAuthStore } from '@/stores/auth'

const TOTAL = 4
const TARGETS = [
  { value: 'penjual', label: 'Penjual' },
  { value: 'platform', label: 'Platform marketplace' },
  { value: 'lembaga', label: 'Lembaga penyelesaian sengketa (BPSK)' },
]
const STEP_TITLES = { 2: 'Detail transaksi', 3: 'Masalah dan tuntutan', 4: 'Identitas dan bukti' }

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const { show } = useToast()

const status = ref('loading') // loading | ready | error
const templates = ref([])
const target = ref(null)
const templateId = ref(null)
const draftTemplate = ref(null) // a loaded draft's template, which may no longer be listed (inactive)
const draft = ref(null) // { id, title, template_active }
// Form values live in memory only: the letter holds names, contacts and order numbers (no browser storage).
const form = reactive({})
const dirty = ref(false)
const heading = ref(null)

const template = computed(
  () => templates.value.find((t) => t.id === templateId.value) ?? (draftTemplate.value?.id === templateId.value ? draftTemplate.value : null),
)
const templateOptions = computed(() => templates.value.filter((t) => t.target === target.value).map((t) => ({ value: t.id, label: t.name })))
const step = computed(() => {
  const n = Number.parseInt(route.query.langkah, 10)
  return template.value && Number.isInteger(n) && n >= 1 && n <= TOTAL ? n : 1
})
const fields = computed(() =>
  (template.value?.placeholders ?? []).map((name) => ({ name, ...fieldFor(name) })).filter((f) => f.step === step.value),
)

function payload() {
  return { complaint_template_id: template.value.id, form_data: Object.fromEntries(template.value.placeholders.map((n) => [n, form[n] ?? ''])) }
}

function setField(name, value) {
  const clean = fieldFor(name).digits ? value.replace(/\D/g, '') : value
  form[name] = clean
  dirty.value = true
  // a dropped character leaves the model unchanged, so Vue would not repaint the input: sync it by hand
  if (clean !== value) nextTick(() => {
    const el = document.getElementById(`surat-${name}`)
    if (el) el.value = clean
  })
}

watch(target, (t) => {
  if (template.value && template.value.target !== t) templateId.value = null
})

// ---- preview: one source of truth (the server), 400 ms after typing stops, stale answers dropped
const letter = ref(null)
const previewLoading = ref(false)
const previewError = ref('')
let timer = null
let seq = 0

async function runPreview() {
  const mine = ++seq
  previewLoading.value = true
  try {
    const res = await previewLetter(payload())
    if (mine === seq) {
      letter.value = res
      previewError.value = ''
    }
  } catch (e) {
    if (mine === seq) previewError.value = e?.message ?? 'Pratinjau gagal dimuat.'
  } finally {
    if (mine === seq) previewLoading.value = false
  }
}

watch(
  () => (template.value ? JSON.stringify(payload()) : null),
  (key) => {
    clearTimeout(timer)
    if (!key) {
      letter.value = null
      return
    }
    timer = setTimeout(runPreview, 400)
  },
)

// ---- loading
async function load() {
  status.value = 'loading'
  try {
    templates.value = await getTemplates()
    if (route.query.draf && auth.isAuthenticated) await loadDraft(route.query.draf)
    // form data never survives a reload, so a deep step without a template would later skip straight past step 2
    if (!template.value && route.query.langkah) await router.replace({ query: { ...route.query, langkah: undefined } })
    status.value = 'ready'
  } catch (e) {
    status.value = 'error'
    show({ type: 'error', message: e?.message ?? 'Template surat gagal dimuat.' })
  }
}

async function loadDraft(id) {
  try {
    const d = await getDraft(id)
    draftTemplate.value = d.complaint_template
    target.value = d.complaint_template.target
    templateId.value = d.complaint_template.id
    Object.assign(form, d.form_data)
    draft.value = { id: d.id, title: d.title, template_active: d.template_active }
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Draf gagal dibuka.' })
    router.replace({ query: { ...route.query, draf: undefined } })
  }
}
onMounted(load)

// ---- steps (same history behaviour as Cek Toko)
const goTo = (s) => router.push({ query: { ...route.query, langkah: s } })
function goBack() {
  const back = router.options.history.state.back
  const backStep = back ? Number.parseInt(router.resolve(back).query.langkah ?? '1', 10) : null
  if (backStep === step.value - 1 && router.resolve(back).path === route.path) router.back()
  else router.replace({ query: { ...route.query, langkah: step.value - 1 } })
}
watch(step, async () => {
  await nextTick()
  heading.value?.focus()
})

const showPreview = ref(false)
async function next() {
  if (step.value < TOTAL) return goTo(step.value + 1)
  showPreview.value = true
  await nextTick()
  document.getElementById('preview-heading')?.focus()
}

// ---- pdf
const pdfBusy = ref(false)
const pdfDone = ref(false)
let pdfTimer = 0
async function pdf() {
  pdfBusy.value = true
  try {
    const { blob, filename } = await downloadLetterPdf(payload())
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = filename
    a.click()
    URL.revokeObjectURL(url)
    show({ type: 'success', message: `${filename} diunduh.` })
    pdfDone.value = true
    clearTimeout(pdfTimer)
    pdfTimer = setTimeout(() => (pdfDone.value = false), 2000)
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'PDF gagal dibuat.' })
  } finally {
    pdfBusy.value = false
  }
}

// ---- drafts (signed-in users only)
const saving = ref(false)
const saveOpen = ref(false)
const draftTitle = ref('')
const titleError = ref('')
function openSave() {
  draftTitle.value = draft.value?.title ?? template.value.name.slice(0, 150)
  titleError.value = ''
  saveOpen.value = true
}
async function save() {
  if (!draftTitle.value.trim()) {
    titleError.value = 'Beri judul draf.'
    return
  }
  saving.value = true
  try {
    const body = { title: draftTitle.value.trim(), ...payload() }
    const saved = draft.value ? await updateDraft(draft.value.id, body) : await createDraft(body)
    draft.value = { ...draft.value, id: saved.id, title: saved.title, template_active: saved.template_active ?? draft.value?.template_active ?? true }
    dirty.value = false
    saveOpen.value = false
    if (String(route.query.draf) !== String(saved.id)) router.replace({ query: { ...route.query, draf: saved.id } })
    show({ type: 'success', message: 'Draf surat tersimpan.' })
  } catch (e) {
    titleError.value = e?.errors?.title?.[0] ?? ''
    show({ type: 'error', message: e?.message ?? 'Draf gagal disimpan.' })
  } finally {
    saving.value = false
  }
}

// ---- unsaved changes
onBeforeRouteLeave(() => {
  if (dirty.value && !window.confirm('Isi surat belum disimpan dan akan hilang. Tinggalkan halaman ini?')) return false
})
const onBeforeUnload = (e) => {
  if (!dirty.value) return
  e.preventDefault()
  e.returnValue = ''
}
onMounted(() => window.addEventListener('beforeunload', onBeforeUnload))
onBeforeUnmount(() => {
  window.removeEventListener('beforeunload', onBeforeUnload)
  clearTimeout(timer)
})

const textarea = 'min-h-28 w-full rounded-md border border-border bg-surface px-3 py-2 text-base text-text hover:border-primary-soft'
</script>

<template>
  <div class="mx-auto w-full max-w-[1120px]">
    <div v-if="status === 'loading'" class="mx-auto flex max-w-[640px] flex-col gap-4">
      <Skeleton shape="line" />
      <Skeleton shape="card" />
    </div>

    <div v-else-if="status === 'error'" class="flex flex-col items-center">
      <EmptyState mood="confused" title="Template surat gagal dimuat." description="Periksa koneksi kamu, lalu coba lagi." />
      <BaseButton @click="load">Coba lagi</BaseButton>
    </div>

    <div v-else class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-8">
      <form class="flex min-w-0 flex-col gap-6" novalidate @submit.prevent="next">
        <StepProgress :current="step" :total="TOTAL" />

        <p v-if="draft && !draft.template_active" role="note" class="rounded-md bg-surface-muted p-3 text-sm">
          Template ini sudah tidak aktif. Draf kamu tetap bisa diubah, disalin, dan diunduh.
        </p>

        <section v-if="step === 1" class="flex flex-col gap-5" aria-labelledby="surat-heading">
          <div>
            <h1 id="surat-heading" ref="heading" tabindex="-1" class="text-2xl font-extrabold outline-none lg:text-[32px] lg:leading-10">Surat komplain</h1>
            <p class="mt-1 text-text-muted">Isi beberapa langkah singkat, lalu salin atau unduh suratnya. Isian tidak disimpan kecuali kamu memilih "Simpan draf".</p>
          </div>
          <div>
            <p class="mb-2 text-sm font-semibold">Surat ini ditujukan ke siapa?</p>
            <OptionGroup v-model="target" name="target" label="Surat ini ditujukan ke siapa?" :options="TARGETS" />
          </div>
          <div v-if="target">
            <p class="mb-2 text-sm font-semibold">Pilih template</p>
            <OptionGroup v-if="templateOptions.length" v-model="templateId" name="template" label="Pilih template" :options="templateOptions" />
            <p v-else class="text-sm text-text-muted">Belum ada template untuk tujuan ini.</p>
            <p v-if="template?.legal_basis" class="mt-3 text-sm text-text-muted">Rujukan: {{ template.legal_basis }}</p>
          </div>
        </section>

        <section v-else class="flex flex-col gap-5" aria-labelledby="surat-heading">
          <div>
            <p class="text-sm font-semibold text-primary">{{ template.name }}</p>
            <h1 id="surat-heading" ref="heading" tabindex="-1" class="mt-1 text-2xl font-extrabold outline-none lg:text-[32px] lg:leading-10">{{ STEP_TITLES[step] }}</h1>
          </div>
          <p v-if="!fields.length" class="text-text-muted">Template ini tidak butuh isian di langkah ini. Lanjutkan ke langkah berikutnya.</p>
          <template v-for="f in fields" :key="f.name">
            <div v-if="f.type === 'textarea'" class="flex flex-col gap-1.5">
              <label :for="`surat-${f.name}`" class="text-sm font-semibold">{{ f.label }}</label>
              <textarea
                :id="`surat-${f.name}`"
                :value="form[f.name] ?? ''"
                rows="4"
                maxlength="1000"
                :aria-describedby="f.hint ? `surat-${f.name}-hint` : undefined"
                :class="textarea"
                @input="setField(f.name, $event.target.value)"
              />
              <p v-if="f.hint" :id="`surat-${f.name}-hint`" class="text-[13px] text-text-muted">{{ f.hint }}</p>
            </div>
            <BaseInput
              v-else
              :id="`surat-${f.name}`"
              :model-value="form[f.name] ?? ''"
              :label="f.label"
              :hint="f.hint"
              :inputmode="f.inputmode"
              maxlength="1000"
              autocomplete="off"
              @update:model-value="setField(f.name, $event)"
            />
          </template>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
          <BaseButton v-if="step > 1" variant="secondary" size="lg" type="button" @click="goBack"><ArrowLeft :size="18" aria-hidden="true" />Sebelumnya</BaseButton>
          <span v-else />
          <BaseButton v-if="step < TOTAL" type="submit" size="lg" :disabled="!template">Berikutnya<ArrowRight :size="18" aria-hidden="true" /></BaseButton>
          <BaseButton v-else type="submit" size="lg" class="lg:hidden"><Eye :size="18" aria-hidden="true" />Lihat surat</BaseButton>
        </div>

        <div v-if="template" class="flex flex-col gap-3 border-t border-border pt-5">
          <template v-if="auth.isAuthenticated">
            <div v-if="saveOpen" class="flex flex-col gap-3">
              <BaseInput id="surat-draft-title" v-model="draftTitle" label="Judul draf" :error="titleError" maxlength="150" autocomplete="off" />
              <div class="flex flex-wrap gap-2">
                <BaseButton data-action="save-confirm" :loading="saving" @click="save"><Save :size="18" aria-hidden="true" />Simpan</BaseButton>
                <BaseButton variant="ghost" @click="saveOpen = false">Batal</BaseButton>
              </div>
            </div>
            <div v-else class="flex flex-wrap items-center gap-3">
              <BaseButton data-action="save" variant="secondary" @click="openSave"><Save :size="18" aria-hidden="true" />{{ draft ? 'Simpan perubahan draf' : 'Simpan draf' }}</BaseButton>
              <RouterLink to="/akun/draf-surat" class="inline-flex min-h-11 items-center text-sm font-semibold text-primary hover:underline">Draf saya</RouterLink>
            </div>
          </template>
          <p v-else class="flex items-start gap-1.5 text-sm text-text-muted">
            <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
            <span><RouterLink :to="{ path: '/masuk', query: { redirect: route.fullPath } }" class="font-semibold text-primary hover:underline">Masuk untuk menyimpan draf</RouterLink>. Tanpa masuk, isian hilang saat halaman ditutup.</span>
          </p>
        </div>
      </form>

      <!-- holds the preview column before a template is chosen, so choosing one does not shift the form on lg -->
      <p v-if="!template" class="hidden rounded-lg bg-surface-muted p-5 text-sm text-text-muted lg:block">
        Pratinjau surat muncul di sini setelah kamu memilih template.
      </p>
      <div v-else class="flex min-w-0 flex-col gap-3 lg:sticky lg:top-24">
        <BaseButton variant="secondary" class="lg:hidden" :aria-expanded="showPreview ? 'true' : 'false'" aria-controls="surat-preview" @click="showPreview = !showPreview">
          <component :is="showPreview ? EyeOff : Eye" :size="18" aria-hidden="true" />{{ showPreview ? 'Sembunyikan pratinjau' : 'Lihat pratinjau' }}
        </BaseButton>
        <div id="surat-preview" :class="showPreview ? 'block' : 'hidden lg:block'">
          <LetterPreview :letter="letter" :loading="previewLoading" :error="previewError" :pdf-busy="pdfBusy" :pdf-done="pdfDone" @pdf="pdf" />
        </div>
      </div>
    </div>
  </div>
</template>
