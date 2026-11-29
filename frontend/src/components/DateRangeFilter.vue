<script setup>
import { computed, ref } from 'vue'
import { CircleAlert } from 'lucide-vue-next'
import BaseCheckbox from './BaseCheckbox.vue'
import ChipGroup from './ChipGroup.vue'

// One filter row above the charts (dataviz): presets, a custom range, and optionally "real data only".
const props = defineProps({
  modelValue: { type: Object, required: true }, // { from: 'YYYY-MM-DD', to: 'YYYY-MM-DD', realOnly: boolean }
  showRealOnly: { type: Boolean, default: true },
})
const emit = defineEmits(['update:modelValue'])

const PRESETS = [3, 6, 12]
const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const monthsBack = (n) => {
  const d = new Date()
  d.setMonth(d.getMonth() - n)
  return iso(d)
}
const error = ref('')

const preset = computed(() => PRESETS.find((n) => props.modelValue.from === monthsBack(n) && props.modelValue.to === iso(new Date())) ?? null)
const options = PRESETS.map((n) => ({ value: n, label: `${n} bulan` }))

function emitRange(next) {
  if (next.from && next.to && next.to < next.from) {
    error.value = 'Tanggal akhir tidak boleh sebelum tanggal awal.'
    return
  }
  error.value = ''
  emit('update:modelValue', next)
}

const choosePreset = (n) => emitRange({ ...props.modelValue, from: monthsBack(n), to: iso(new Date()) })
</script>

<template>
  <div class="flex flex-col gap-3 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border md:flex-row md:flex-wrap md:items-end">
    <div class="flex flex-col gap-1.5">
      <span class="text-sm font-semibold">Rentang waktu</span>
      <ChipGroup :model-value="preset" :options="options" label="Rentang waktu" @update:model-value="choosePreset" />
    </div>
    <div class="flex flex-wrap gap-3">
      <div class="flex flex-col gap-1.5">
        <label for="range-from" class="text-sm font-semibold">Dari</label>
        <input
          id="range-from"
          type="date"
          :value="modelValue.from"
          :max="modelValue.to"
          class="min-h-11 rounded-md border border-border bg-surface px-3 text-text"
          @change="emitRange({ ...modelValue, from: $event.target.value })"
        />
      </div>
      <div class="flex flex-col gap-1.5">
        <label for="range-to" class="text-sm font-semibold">Sampai</label>
        <input
          id="range-to"
          type="date"
          :value="modelValue.to"
          :min="modelValue.from"
          :aria-invalid="error ? 'true' : undefined"
          :aria-describedby="error ? 'range-error' : undefined"
          class="min-h-11 rounded-md border bg-surface px-3 text-text"
          :class="error ? 'border-error' : 'border-border'"
          @change="emitRange({ ...modelValue, to: $event.target.value })"
        />
      </div>
    </div>
    <BaseCheckbox v-if="showRealOnly" id="range-real" :model-value="modelValue.realOnly" @update:model-value="emitRange({ ...modelValue, realOnly: $event })">
      Hanya data asli
    </BaseCheckbox>
    <p v-if="error" id="range-error" role="alert" class="flex items-start gap-1.5 text-[13px] font-semibold text-error md:basis-full">
      <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ error }}
    </p>
  </div>
</template>
