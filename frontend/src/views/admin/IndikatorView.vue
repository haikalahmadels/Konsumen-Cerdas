<script setup>
import { onMounted, ref } from 'vue'
import { ChevronDown } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import Skeleton from '@/components/Skeleton.vue'
import IndicatorEditor from './IndicatorEditor.vue'
import { getAdminIndicators } from '@/api/adminIndicators'
import { getAdminModules } from '@/api/adminModules'
import { useToast } from '@/composables/useToast'

const { show } = useToast()
const indicators = ref([])
const modules = ref([])
const weightTotal = ref(1)
const loading = ref(true)
const open = ref(new Set()) // keeps cards open after a save re-renders them
const toggle = (id, e) => {
  const next = new Set(open.value)
  e.target.open ? next.add(id) : next.delete(id)
  open.value = next
}
const fmt = (n) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 4, maximumFractionDigits: 4 }).format(n)

async function load() {
  try {
    const [res, mods] = await Promise.all([getAdminIndicators(), getAdminModules({ per_page: 50 })])
    indicators.value = res.data
    weightTotal.value = res.meta.weight_total
    modules.value = mods.data.map((m) => ({ id: m.id, title: m.title }))
  } catch (err) {
    show({ type: 'error', message: err?.message ?? 'Indikator gagal dimuat.' })
  } finally {
    loading.value = false
  }
}
onMounted(load)
</script>

<template>
  <div class="flex max-w-[880px] flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Indikator risk scorer</h1>
        <p class="mt-1 text-text-muted">Total bobot indikator aktif: <strong>{{ fmt(weightTotal) }}</strong></p>
      </div>
      <BaseButton variant="secondary" to="/admin/indikator/bobot">Ubah bobot AHP</BaseButton>
    </div>

    <template v-if="loading">
      <Skeleton shape="card" />
      <Skeleton shape="card" />
    </template>

    <!-- cards on every width (UI/UX Pro Max: no wide tables on phones) -->
    <ul v-else class="flex flex-col gap-3">
      <li v-for="i in indicators" :key="`${i.id}-${i.question}-${i.options.length}`">
        <details :open="open.has(i.id)" class="rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border" @toggle="toggle(i.id, $event)">
          <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3">
            <span>
              <span class="font-bold">{{ i.code }}</span> · {{ i.question }}
              <span class="block text-sm text-text-muted">
                Bobot {{ fmt(i.weight) }} · {{ i.options.length }} pilihan · {{ i.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </span>
            <ChevronDown :size="18" class="shrink-0" aria-hidden="true" />
          </summary>
          <div class="pt-4"><IndicatorEditor :indicator="i" :modules="modules" @changed="load" /></div>
        </details>
      </li>
    </ul>
  </div>
</template>
