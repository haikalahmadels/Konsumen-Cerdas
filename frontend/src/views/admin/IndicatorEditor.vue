<script setup>
import { reactive, ref } from 'vue'
import { Plus, Trash2 } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseCheckbox from '@/components/BaseCheckbox.vue'
import BaseInput from '@/components/BaseInput.vue'
import { createOption, deleteOption, updateIndicator, updateOption } from '@/api/adminIndicators'
import { useToast } from '@/composables/useToast'

const props = defineProps({
  indicator: { type: Object, required: true },
  modules: { type: Array, default: () => [] }, // { id, title }[] for the recommendation select
})
const emit = defineEmits(['changed'])
const { show } = useToast()

const form = reactive({
  question: props.indicator.question,
  description: props.indicator.description ?? '',
  sort_order: String(props.indicator.sort_order ?? 0),
  is_active: props.indicator.is_active,
  edu_module_id: props.indicator.edu_module_id ?? '',
})
const options = ref(props.indicator.options.map((o) => ({ ...o, risk_value: String(o.risk_value), explanation: o.explanation ?? '', red_flag_key: o.red_flag_key ?? '' })))
const fresh = () => ({ label: '', risk_value: '', explanation: '', red_flag_key: '' })
const draft = ref(fresh())
const errors = ref({}) // key: 'indicator' | option id | 'new' → { field: [msg] }
const busy = ref('')
const confirming = ref(null)

const FLAGS = [
  { value: '', label: 'Tidak ada' },
  { value: 'personal_account', label: 'Rekening pribadi (I4)' },
  { value: 'off_platform', label: 'Transaksi di luar platform (I6)' },
]

const optionBody = (o) => ({ label: o.label, risk_value: Number(o.risk_value), explanation: o.explanation || null, red_flag_key: o.red_flag_key || null })

async function run(key, request, success) {
  busy.value = key
  errors.value = { ...errors.value, [key]: {} }
  try {
    await request()
    show({ type: 'success', message: success })
    emit('changed')
  } catch (err) {
    if (err?.status === 422) errors.value = { ...errors.value, [key]: err.errors ?? {} }
    show({ type: 'error', message: err?.message ?? 'Gagal menyimpan.' })
  } finally {
    busy.value = ''
  }
}

const saveIndicator = () =>
  run(
    'indicator',
    () =>
      updateIndicator(props.indicator.id, {
        code: props.indicator.code,
        weight: props.indicator.weight,
        edu_module_id: form.edu_module_id || null,
        question: form.question,
        description: form.description || null,
        sort_order: Number(form.sort_order),
        is_active: form.is_active,
      }),
    'Indikator tersimpan.',
  )
const saveOption = (o) => run(o.id, () => updateOption(o.id, optionBody(o)), 'Pilihan jawaban tersimpan.')
const removeOption = (o) => run(o.id, () => deleteOption(o.id), 'Pilihan jawaban dihapus.')
async function addOption() {
  await run('new', () => createOption(props.indicator.id, optionBody(draft.value)), 'Pilihan jawaban ditambahkan.')
  if (!Object.keys(errors.value.new ?? {}).length) draft.value = fresh()
}

const err = (key, field) => errors.value[key]?.[field]?.[0] ?? ''
</script>

<template>
  <div class="flex flex-col gap-6">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="saveIndicator">
      <BaseInput :id="`q-${indicator.id}`" v-model="form.question" label="Pertanyaan" :error="err('indicator', 'question')" />
      <BaseInput :id="`d-${indicator.id}`" v-model="form.description" label="Petunjuk" :error="err('indicator', 'description')" />
      <BaseInput :id="`s-${indicator.id}`" v-model="form.sort_order" label="Urutan" inputmode="numeric" :error="err('indicator', 'sort_order')" />
      <div class="flex flex-col gap-1.5">
        <label :for="`m-${indicator.id}`" class="text-sm font-semibold">Modul yang direkomendasikan</label>
        <select :id="`m-${indicator.id}`" v-model="form.edu_module_id" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text">
          <option value="">Tidak ada</option>
          <option v-for="m in modules" :key="m.id" :value="m.id">{{ m.title }}</option>
        </select>
        <p class="text-[13px] text-text-muted">Tampil di hasil Cek Toko kalau jawaban indikator ini bernilai 50 atau lebih.</p>
      </div>
      <BaseCheckbox :id="`a-${indicator.id}`" v-model="form.is_active">Aktif (tampil di kuesioner)</BaseCheckbox>
      <p class="text-[13px] text-text-muted">Bobot diubah di halaman Bobot AHP supaya totalnya tetap 1.</p>
      <BaseButton type="submit" :loading="busy === 'indicator'" class="self-start">Simpan indikator</BaseButton>
    </form>

    <section :aria-labelledby="`opsi-${indicator.id}`" class="flex flex-col gap-3">
      <h3 :id="`opsi-${indicator.id}`" class="font-bold">Pilihan jawaban</h3>

      <form
        v-for="o in options"
        :key="o.id"
        class="flex flex-col gap-3 rounded-md border border-border p-3"
        novalidate
        @submit.prevent="saveOption(o)"
      >
        <BaseInput :id="`ol-${o.id}`" v-model="o.label" label="Teks pilihan" :error="err(o.id, 'label')" />
        <BaseInput :id="`ov-${o.id}`" v-model="o.risk_value" label="Nilai risiko (0–100)" inputmode="numeric" :error="err(o.id, 'risk_value')" />
        <BaseInput :id="`oe-${o.id}`" v-model="o.explanation" label="Penjelasan" hint="Tampil di hasil kalau nilainya 50 atau lebih." :error="err(o.id, 'explanation')" />
        <label :for="`of-${o.id}`" class="text-sm font-semibold">Penanda red flag</label>
        <select :id="`of-${o.id}`" v-model="o.red_flag_key" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text">
          <option v-for="f in FLAGS" :key="f.value" :value="f.value">{{ f.label }}</option>
        </select>

        <div v-if="confirming === o.id" role="alert" class="flex flex-wrap items-center gap-2 rounded-md bg-surface-muted p-3 text-sm">
          <span class="flex-1">Hapus pilihan "{{ o.label }}"? Hasil lama tetap aman.</span>
          <BaseButton variant="danger" type="button" :loading="busy === o.id" @click="removeOption(o)">Ya, hapus</BaseButton>
          <BaseButton variant="ghost" type="button" @click="confirming = null">Batal</BaseButton>
        </div>
        <div v-else class="flex flex-wrap gap-2">
          <BaseButton type="submit" variant="secondary" :loading="busy === o.id">Simpan pilihan</BaseButton>
          <BaseButton type="button" variant="danger-ghost" @click="confirming = o.id"><Trash2 :size="16" aria-hidden="true" />Hapus</BaseButton>
        </div>
      </form>

      <form class="flex flex-col gap-3 rounded-md border border-dashed border-border p-3" novalidate @submit.prevent="addOption">
        <p class="font-semibold">Tambah pilihan</p>
        <BaseInput :id="`nl-${indicator.id}`" v-model="draft.label" label="Teks pilihan" :error="err('new', 'label')" />
        <BaseInput :id="`nv-${indicator.id}`" v-model="draft.risk_value" label="Nilai risiko (0–100)" inputmode="numeric" :error="err('new', 'risk_value')" />
        <BaseInput :id="`ne-${indicator.id}`" v-model="draft.explanation" label="Penjelasan" :error="err('new', 'explanation')" />
        <label :for="`nf-${indicator.id}`" class="text-sm font-semibold">Penanda red flag</label>
        <select :id="`nf-${indicator.id}`" v-model="draft.red_flag_key" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text">
          <option v-for="f in FLAGS" :key="f.value" :value="f.value">{{ f.label }}</option>
        </select>
        <BaseButton type="submit" variant="secondary" :loading="busy === 'new'" class="self-start"><Plus :size="16" aria-hidden="true" />Tambah</BaseButton>
      </form>
    </section>
  </div>
</template>
