<script setup>
import { computed, ref, watch } from 'vue'
import { Line } from 'vue-chartjs'
import { CategoryScale, Chart as ChartJS, Legend, LinearScale, LineElement, PointElement, Tooltip } from 'chart.js'
import { getStats } from '@/api/stats'
import BarList from '@/components/BarList.vue'
import BaseButton from '@/components/BaseButton.vue'
import ChartPanel from '@/components/ChartPanel.vue'
import DateRangeFilter from '@/components/DateRangeFilter.vue'
import RiskBadge from '@/components/RiskBadge.vue'
import SeedDataBadge from '@/components/SeedDataBadge.vue'
import Skeleton from '@/components/Skeleton.vue'
import StatCard from '@/components/StatCard.vue'
import { useRangeQuery } from '@/composables/useRangeQuery'
import { useTheme } from '@/composables/useTheme'
import { chartTheme } from '@/design/chartTheme'
import { RISK_META } from '@/design/risk'

ChartJS.register(LineElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend)

const range = useRangeQuery()
const { isDark } = useTheme()
const stats = ref(null)
const error = ref('')
const retryable = ref(true) // a 422 means the range itself is invalid: retrying the same one cannot help
let requestId = 0

async function load() {
  const id = ++requestId // a slower earlier response must not overwrite a newer filter
  error.value = ''
  try {
    const data = await getStats({ from: range.value.from, to: range.value.to, real_only: range.value.realOnly })
    if (id === requestId) stats.value = data
  } catch (err) {
    if (id !== requestId) return
    error.value = err?.message ?? 'Statistik gagal dimuat.'
    retryable.value = err?.status !== 422
  }
}
watch(range, load, { immediate: true })

const num = (n, dp = 1) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: dp }).format(n)
const monthLabel = (ym) => {
  const [y, m] = ym.split('-').map(Number)
  return new Intl.DateTimeFormat('id-ID', { month: 'short', year: 'numeric' }).format(new Date(y, m - 1, 1))
}

const total = computed(() => stats.value?.summary.total_assessments ?? 0)
const theme = computed(() => chartTheme(isDark.value))

const risk = computed(() =>
  (stats.value?.risk_distribution ?? []).map((r) => {
    const pct = total.value ? (r.count / total.value) * 100 : 0
    return { level: r.risk_level, label: RISK_META[r.risk_level].short, value: r.count, pct, display: `${num(pct)}% · ${num(r.count, 0)} penilaian` }
  }),
)

const trend = computed(() => stats.value?.monthly_trend ?? [])
const hasReports = computed(() => trend.value.some((m) => m.reports > 0))
const trendData = computed(() => {
  const [c1, c2] = theme.value.series
  const line = (label, key, color) => ({ label, data: trend.value.map((m) => m[key]), borderColor: color, backgroundColor: color, borderWidth: 2, pointRadius: 4, pointHoverRadius: 6, pointBorderColor: 'transparent', tension: 0 })
  return {
    labels: trend.value.map((m) => monthLabel(m.month)),
    datasets: [line('Penilaian', 'assessments', c1), ...(hasReports.value ? [line('Laporan', 'reports', c2)] : [])],
  }
})
const trendOptions = computed(() => {
  const t = theme.value
  const tick = { color: t.label, font: t.font }
  return {
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false }, // hover anywhere in a month column
    plugins: {
      legend: { display: hasReports.value, labels: { ...tick, usePointStyle: true } },
      tooltip: { backgroundColor: t.tooltip.bg, titleColor: t.tooltip.text, bodyColor: t.tooltip.text, borderColor: t.grid, borderWidth: 1, titleFont: t.font, bodyFont: t.font },
    },
    scales: {
      x: { grid: { display: false }, ticks: tick },
      y: { beginAtZero: true, grid: { color: t.grid }, ticks: { ...tick, precision: 0 } },
    },
    animation: { duration: 400 },
  }
})

const categories = computed(() =>
  (stats.value?.risky_categories ?? []).map((c) => ({ label: c.product_category, value: c.avg_score, display: `${num(c.avg_score)} · ${num(c.assessments, 0)} penilaian` })),
)
const indicators = computed(() => (stats.value?.top_indicators ?? []).map((i) => ({ label: i.name, value: i.high_value_count, display: `${num(i.high_value_count, 0)} kali` })))
const fraudModes = computed(() => (stats.value?.top_fraud_modes ?? []).map((f) => ({ label: f.fraud_mode, value: f.count, display: `${num(f.count, 0)} laporan` })))
</script>

<template>
  <div class="mx-auto flex w-full max-w-[1120px] flex-col gap-4">
    <div class="flex flex-col gap-2">
      <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Statistik</h1>
      <p class="text-text-muted">Gambaran penilaian toko dari pengguna KonsumenCerdas. Data ditampilkan tanpa nama toko atau identitas pengguna.</p>
    </div>

    <DateRangeFilter v-model="range" />

    <div v-if="error" role="alert" class="flex flex-col items-start gap-3 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
      <p class="font-semibold text-error">{{ error }}</p>
      <BaseButton v-if="retryable" variant="secondary" @click="load">Coba lagi</BaseButton>
    </div>

    <template v-else-if="!stats">
      <div class="grid gap-4 md:grid-cols-2"><Skeleton shape="card" /><Skeleton shape="card" /></div>
      <Skeleton shape="chart" />
    </template>

    <template v-else>
      <SeedDataBadge v-if="stats.contains_seed_data" class="self-start" />

      <div class="grid gap-4 md:grid-cols-2">
        <StatCard label="Total penilaian" :value="total" />
        <StatCard label="Persentase risiko tinggi" :value="stats.summary.high_risk_percentage" suffix="%" />
      </div>

      <div class="grid gap-4 lg:grid-cols-12">
        <ChartPanel
          class="lg:col-span-5"
          title="Distribusi tingkat risiko"
          :summary="risk.map((r) => `${r.label} ${r.value} penilaian`).join(', ')"
          :columns="['Tingkat', 'Jumlah (persentase)']"
          :rows="risk.map((r) => [r.label, `${num(r.value, 0)} (${num(r.pct)}%)`])"
          :empty="total === 0"
        >
          <BarList :items="risk" :max="total" :color="theme.single">
            <template #label="{ item }"><RiskBadge :level="item.level" /></template>
          </BarList>
        </ChartPanel>

        <ChartPanel
          class="lg:col-span-7"
          title="Tren penilaian per bulan"
          :summary="trend.map((m) => `${monthLabel(m.month)}: ${m.assessments} penilaian`).join(', ')"
          :columns="hasReports ? ['Bulan', 'Penilaian', 'Laporan'] : ['Bulan', 'Penilaian']"
          :rows="trend.map((m) => [monthLabel(m.month), m.assessments, ...(hasReports ? [m.reports] : [])])"
          :empty="total === 0"
        >
          <div class="h-64"><Line :key="String(isDark)" :data="trendData" :options="trendOptions" /></div>
        </ChartPanel>

        <ChartPanel
          class="lg:col-span-6"
          title="Kategori produk paling berisiko"
          :summary="categories.map((c) => `${c.label} skor rata-rata ${num(c.value)}`).join(', ')"
          :columns="['Kategori', 'Skor rata-rata', 'Penilaian']"
          :rows="(stats.risky_categories ?? []).map((c) => [c.product_category, num(c.avg_score), c.assessments])"
          :empty="categories.length === 0"
        >
          <p class="text-sm text-text-muted">Skor rata-rata 0–100, hanya kategori dengan minimal 3 penilaian.</p>
          <BarList :items="categories" :max="100" :color="theme.single" />
        </ChartPanel>

        <ChartPanel
          class="lg:col-span-6"
          title="Tanda bahaya yang paling sering muncul"
          :summary="indicators.map((i) => `${i.label} ${i.value} kali`).join(', ')"
          :columns="['Indikator', 'Jumlah jawaban berisiko']"
          :rows="indicators.map((i) => [i.label, i.value])"
          :empty="indicators.length === 0"
        >
          <p class="text-sm text-text-muted">Berapa kali jawaban bernilai risiko 50 atau lebih dipilih.</p>
          <BarList :items="indicators" :color="theme.single" />
        </ChartPanel>

        <ChartPanel
          v-if="fraudModes.length"
          class="lg:col-span-12"
          title="Modus penipuan yang paling sering dilaporkan"
          :summary="fraudModes.map((f) => `${f.label} ${f.value} laporan`).join(', ')"
          :columns="['Modus', 'Laporan']"
          :rows="fraudModes.map((f) => [f.label, f.value])"
        >
          <BarList :items="fraudModes" :color="theme.single" />
        </ChartPanel>
      </div>
      <div class="flex flex-col items-start gap-2 rounded-lg bg-surface-muted p-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm">Pernah tertipu saat belanja online? Laporkan modusnya supaya orang lain lebih waspada.</p>
        <BaseButton variant="secondary" to="/lapor">Laporkan penipuan</BaseButton>
      </div>
    </template>
  </div>
</template>
