<script setup>
import { computed, ref } from 'vue'
import { CircleAlert } from 'lucide-vue-next'
import BaseCheckbox from './BaseCheckbox.vue'
import ChipGroup from './ChipGroup.vue'
import { isoDate, monthsBack } from '@/composables/useRangeQuery'

// One filter row above the charts (dataviz): presets, a custom range, and optionally "real data only".
const props = defineProps({
  modelValue: { type: Object, required: true }, // { from: 'YYYY-MM-DD', to: 'YYYY-MM-DD', realOnly: boolean }
  showRealOnly: { type: Boolean, default: true },
})
const emit = defineEmits(['update:modelValue'])

const PRESETS = [3, 6, 12]
const iso = isoDate
const error = ref('')
const invalid = ref(null) // 'from' | 'to': the field whose change was refused
const MAX_MONTHS = 24 // same limit as StatsRequest

const preset = computed(() => PRESETS.find((n) => props.modelValue.from === monthsBack(n) && props.modelValue.to === iso(new Date())) ?? null)
const options = PRESETS.map((n) => ({ value: n, label: `${n} bulan` }))

function emitRange(next, field = null, input = null) {
  const limit = new Date(next.from)
  limit.setMonth(limit.getMonth() + MAX_MONTHS)
  const message =
    next.from && next.to && next.to < next.from
      ? 'Tanggal akhir tidak boleh sebelum tanggal awal.'
      : next.from && next.to && new Date(next.to) > limit
        ? 'Rentang tanggal maksimal 24 bulan.'
        : ''
  error.value = message
  invalid.value = message ? field : null
  if (message) {
    if (input) input.value = field === 'from' ? props.modelValue.from : props.modelValue.to // show what is still applied
    return
  }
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
          :aria-invalid="invalid === 'from' ? 'true' : undefined"
          :aria-describedby="invalid === 'from' ? 'range-error' : undefined"
          class="min-h-11 rounded-md border bg-surface px-3 text-text"
          :class="invalid === 'from' ? 'border-error' : 'border-border'"
          @change="emitRange({ ...modelValue, from: $event.target.value }, 'from', $event.target)"
        />
      </div>
      <div class="flex flex-col gap-1.5">
        <label for="range-to" class="text-sm font-semibold">Sampai</label>
        <input
          id="range-to"
          type="date"
          :value="modelValue.to"
          :min="modelValue.from"
          :aria-invalid="invalid === 'to' ? 'true' : undefined"
          :aria-describedby="invalid === 'to' ? 'range-error' : undefined"
          class="min-h-11 rounded-md border bg-surface px-3 text-text"
          :class="invalid === 'to' ? 'border-error' : 'border-border'"
          @change="emitRange({ ...modelValue, to: $event.target.value }, 'to', $event.target)"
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
