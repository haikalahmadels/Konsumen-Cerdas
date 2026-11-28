<script setup>
import { computed, onMounted, ref } from 'vue'
import { CircleAlert, CircleCheck } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import Skeleton from '@/components/Skeleton.vue'
import { getAdminIndicators, updateWeights } from '@/api/adminIndicators'
import { useToast } from '@/composables/useToast'

const { show } = useToast()
const rows = ref([]) // active indicators: { id, code, question, weight: string }
const cr = ref('')
const note = ref('')
const crTouched = ref(false)
const busy = ref(false)
const loading = ref(true)

// Accepts "0,25" as well as "0.25" (Indonesian keyboards).
const num = (v) => Number(String(v).trim().replace(',', '.'))
const fmt = (n) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 4, maximumFractionDigits: 4 }).format(n)

const total = computed(() => Math.round(rows.value.reduce((s, r) => s + (num(r.weight) || 0), 0) * 10000) / 10000)
const totalOk = computed(() => Math.abs(total.value - 1) <= 0.0001)
const crValue = computed(() => num(cr.value))
const crOk = computed(() => cr.value !== '' && Number.isFinite(crValue.value) && crValue.value >= 0 && crValue.value < 0.1)
const weightsOk = computed(() => rows.value.every((r) => Number.isFinite(num(r.weight)) && num(r.weight) >= 0 && num(r.weight) <= 1))
const canSave = computed(() => totalOk.value && crOk.value && weightsOk.value && !busy.value)
const crError = computed(() => ((crTouched.value || cr.value !== '') && !crOk.value ? 'Consistency ratio harus di bawah 0,10.' : ''))

async function load() {
  loading.value = true
  try {
    const res = await getAdminIndicators()
    rows.value = res.data.filter((i) => i.is_active).map((i) => ({ id: i.id, code: i.code, question: i.question, weight: String(i.weight) }))
  } catch (err) {
    show({ type: 'error', message: err?.message ?? 'Data bobot gagal dimuat.' })
  } finally {
    loading.value = false
  }
}
onMounted(load)

async function save() {
  if (!canSave.value) return
  busy.value = true
  try {
    await updateWeights({
      weights: rows.value.map((r) => ({ id: r.id, weight: num(r.weight) })),
      consistency_ratio: crValue.value,
      note: note.value.trim() || null,
    })
    show({ type: 'success', message: 'Bobot tersimpan. Penilaian baru memakai bobot ini.' })
  } catch (err) {
    show({ type: 'error', message: err?.message ?? 'Bobot gagal disimpan.' })
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="flex max-w-[720px] flex-col gap-6">
    <div>
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Bobot AHP</h1>
      <p class="mt-1 text-text-muted">Masukkan bobot hasil AHP untuk semua indikator aktif sekaligus. Penilaian yang sudah ada tetap memakai bobot lamanya.</p>
    </div>

    <Skeleton v-if="loading" shape="card" />

    <form v-else class="flex flex-col gap-4" novalidate @submit.prevent="save">
      <BaseInput
        v-for="r in rows"
        :id="`bobot-${r.id}`"
        :key="r.id"
        v-model="r.weight"
        :label="`${r.code} · ${r.question}`"
        inputmode="decimal"
        autocomplete="off"
      />

      <p
        role="status"
        class="flex items-center gap-2 text-sm font-bold"
        :class="totalOk ? 'text-risk-low' : 'text-error'"
      >
        <component :is="totalOk ? CircleCheck : CircleAlert" :size="18" aria-hidden="true" />
        Total bobot: {{ fmt(total) }}<span v-if="!totalOk" class="font-semibold"> (harus 1,0000)</span>
      </p>

      <BaseInput
        id="bobot-cr"
        v-model="cr"
        label="Consistency ratio (CR)"
        hint="Harus di bawah 0,10."
        inputmode="decimal"
        autocomplete="off"
        :error="crError"
        @blur="crTouched = true"
      />
      <BaseInput id="bobot-note" v-model="note" label="Catatan" hint="Contoh: Hasil AHP 4 pakar, Desember 2026." maxlength="255" autocomplete="off" />

      <BaseButton type="submit" size="lg" :loading="busy" :disabled="!canSave">Simpan bobot</BaseButton>
    </form>
  </div>
</template>
