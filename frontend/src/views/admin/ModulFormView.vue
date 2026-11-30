<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { CircleAlert, Trash2 } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseCheckbox from '@/components/BaseCheckbox.vue'
import BaseInput from '@/components/BaseInput.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import Skeleton from '@/components/Skeleton.vue'
import { createModule, deleteModule, getAdminModules, updateModule } from '@/api/adminModules'
import { renderMarkdown } from '@/design/markdown'
import { useToast } from '@/composables/useToast'

const CATEGORIES = [
  { value: 'hak_konsumen', label: 'Hak Konsumen' },
  { value: 'toko_berisiko', label: 'Toko Berisiko' },
  { value: 'ulasan_palsu', label: 'Ulasan Palsu' },
  { value: 'cara_komplain', label: 'Cara Komplain' },
]

const route = useRoute()
const router = useRouter()
const { show } = useToast()
const id = computed(() => route.params.id ?? null)

const form = reactive({ title: '', slug: '', category: 'hak_konsumen', summary: '', content: '', reading_minutes: '5', sort_order: '0', is_published: true })
const slugTouched = ref(false)
const preview = ref(false)
const errors = ref({})
const busy = ref(false)
const confirming = ref(false)
const loading = ref(!!id.value)
const summary = ref(null)
const fieldIds = Object.fromEntries(['title', 'slug', 'category', 'summary', 'content', 'reading_minutes', 'sort_order'].map((f) => [f, `modul-${f.replace('_', '-')}`]))

// "Hak Konsumen Dasar!" → "hak-konsumen-dasar" (same pattern the API validates).
const slugify = (s) =>
  s
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')

function onTitle(value) {
  form.title = value
  if (!slugTouched.value) form.slug = slugify(value)
}
function onSlug(value) {
  form.slug = value
  slugTouched.value = true
}

const html = computed(() => renderMarkdown(form.content))
const err = (f) => errors.value[f]?.[0] ?? ''

onMounted(async () => {
  if (!id.value) return
  try {
    // shortcut: no GET /admin/modules/{id}; the list (≤ 50 modules) is enough for this project.
    const res = await getAdminModules({ per_page: 50 })
    const m = res.data.find((x) => String(x.id) === String(id.value))
    if (!m) throw new Error('Materi tidak ditemukan.')
    Object.assign(form, { ...m, reading_minutes: String(m.reading_minutes), sort_order: String(m.sort_order) })
    slugTouched.value = true
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Materi gagal dimuat.' })
  } finally {
    loading.value = false
  }
})

async function save() {
  if (busy.value) return
  busy.value = true
  errors.value = {}
  const body = { ...form, reading_minutes: Number(form.reading_minutes), sort_order: Number(form.sort_order) }
  try {
    if (id.value) await updateModule(id.value, body)
    else await createModule(body)
    show({ type: 'success', message: 'Materi tersimpan.' })
    router.push('/admin/modul')
  } catch (e) {
    if (e?.status === 422) {
      errors.value = e.errors ?? {}
      await nextTick()
      summary.value?.focus()
    } else show({ type: 'error', message: e?.message ?? 'Materi gagal disimpan.' })
  } finally {
    busy.value = false
  }
}

async function remove() {
  busy.value = true
  try {
    await deleteModule(id.value)
    show({ type: 'success', message: 'Materi dihapus.' })
    router.push('/admin/modul')
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Materi gagal dihapus.' })
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="flex max-w-[880px] flex-col gap-6">
    <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">{{ id ? 'Ubah materi' : 'Materi baru' }}</h1>

    <Skeleton v-if="loading" shape="card" />

    <form v-else class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <FormErrorSummary ref="summary" :errors="errors" :field-ids="fieldIds" />
      <BaseInput id="modul-title" :model-value="form.title" label="Judul" maxlength="150" :error="err('title')" @update:model-value="onTitle" />
      <BaseInput
        id="modul-slug"
        :model-value="form.slug"
        label="Slug (alamat halaman)"
        hint="Huruf kecil, angka, dan tanda hubung. Contoh: hak-konsumen-dasar"
        :error="err('slug')"
        @update:model-value="onSlug"
      />

      <div class="flex flex-col gap-1.5">
        <label for="modul-category" class="text-sm font-semibold">Kategori</label>
        <select id="modul-category" v-model="form.category" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text">
          <option v-for="c in CATEGORIES" :key="c.value" :value="c.value">{{ c.label }}</option>
        </select>
      </div>

      <BaseInput id="modul-summary" v-model="form.summary" label="Ringkasan" :hint="`${form.summary.length}/255`" maxlength="255" :error="err('summary')" />

      <div class="grid gap-4 sm:grid-cols-2">
        <BaseInput id="modul-reading-minutes" v-model="form.reading_minutes" label="Waktu baca (menit)" inputmode="numeric" :error="err('reading_minutes')" />
        <BaseInput id="modul-sort-order" v-model="form.sort_order" label="Urutan" inputmode="numeric" :error="err('sort_order')" />
      </div>
      <BaseCheckbox id="modul-published" v-model="form.is_published">Tampilkan ke publik</BaseCheckbox>

      <div class="flex flex-col gap-1.5">
        <div class="flex items-center justify-between">
          <label for="modul-content" class="text-sm font-semibold">Isi (Markdown)</label>
          <BaseButton type="button" variant="ghost" :aria-pressed="preview ? 'true' : 'false'" @click="preview = !preview">{{ preview ? 'Sunting' : 'Pratinjau' }}</BaseButton>
        </div>
        <!-- eslint-disable-next-line vue/no-v-html -- sanitised by renderMarkdown -->
        <div v-if="preview" class="prose-kc rounded-md border border-border bg-surface p-4" v-html="html" />
        <textarea
          v-show="!preview"
          id="modul-content"
          v-model="form.content"
          rows="16"
          :aria-invalid="err('content') ? 'true' : undefined"
          :aria-describedby="err('content') ? 'modul-content-error' : undefined"
          class="rounded-md border bg-surface px-3 py-2 font-mono text-sm text-text"
          :class="err('content') ? 'border-error' : 'border-border'"
        />
        <p v-if="err('content')" id="modul-content-error" class="flex items-start gap-1.5 text-[13px] font-semibold text-error">
          <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ err('content') }}
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <BaseButton type="submit" size="lg" :loading="busy">Simpan materi</BaseButton>
        <BaseButton type="button" variant="ghost" to="/admin/modul">Batal</BaseButton>
        <template v-if="id">
          <div v-if="confirming" role="alert" class="flex flex-wrap items-center gap-2 rounded-md bg-surface-muted p-3 text-sm">
            <span>Hapus materi ini? Progres pengguna ikut hilang dari daftar.</span>
            <BaseButton type="button" variant="danger" :loading="busy" @click="remove">Ya, hapus</BaseButton>
            <BaseButton type="button" variant="ghost" @click="confirming = false">Batal</BaseButton>
          </div>
          <BaseButton v-else type="button" variant="danger-ghost" @click="confirming = true"><Trash2 :size="16" aria-hidden="true" />Hapus</BaseButton>
        </template>
      </div>
    </form>
  </div>
</template>
