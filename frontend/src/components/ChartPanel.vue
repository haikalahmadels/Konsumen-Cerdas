<script setup>
import { onBeforeUnmount, ref, useId, watch } from 'vue'
import { onVisible } from '@/directives/motion'
import { Table2 } from 'lucide-vue-next'

// Every chart ships with a text alternative and a table of the same numbers (dataviz: colour is never the only channel).
defineProps({
  title: { type: String, required: true },
  summary: { type: String, required: true }, // one-sentence reading of the chart for screen readers
  columns: { type: Array, required: true },
  rows: { type: Array, required: true },
  empty: { type: Boolean, default: false },
})

const showTable = ref(false)
const tableId = useId()

// draw (and animate) the chart only once the panel scrolls into view
const area = ref(null)
const seen = ref(false)
let seenObserver
// the area only exists while there is data: watch it instead of reading it once on mount
watch(
  area,
  (el) => {
    seenObserver?.disconnect()
    seenObserver = el ? onVisible(el, () => (seen.value = true)) : null
  },
  { flush: 'post' },
)
onBeforeUnmount(() => seenObserver?.disconnect())
</script>

<template>
  <section class="flex flex-col gap-3 rounded-lg bg-surface p-4 shadow-card md:p-5 dark:border dark:border-border">
    <div class="flex items-start justify-between gap-3">
      <h2 class="text-lg font-bold">{{ title }}</h2>
      <button
        v-if="!empty"
        type="button"
        class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-md px-2 text-sm font-semibold text-primary hover:bg-surface-muted"
        :aria-expanded="showTable ? 'true' : 'false'"
        :aria-controls="tableId"
        @click="showTable = !showTable"
      >
        <Table2 :size="16" aria-hidden="true" />{{ showTable ? 'Sembunyikan tabel' : 'Lihat tabel' }}
      </button>
    </div>

    <p v-if="empty" class="py-6 text-center text-sm text-text-muted">Belum ada data untuk rentang ini.</p>
    <template v-else>
      <div ref="area" role="img" :aria-label="summary"><slot v-if="seen" /></div>
      <div v-if="showTable" :id="tableId" class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <caption class="sr-only">{{ title }}</caption>
          <thead>
            <tr class="border-b border-border">
              <th v-for="c in columns" :key="c" scope="col" class="py-2 pr-4 font-semibold">{{ c }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(r, i) in rows" :key="i" class="border-b border-border last:border-0">
              <td v-for="(cell, j) in r" :key="j" class="py-2 pr-4" :class="j === 0 ? '' : 'tabular-nums'">{{ cell }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </section>
</template>
