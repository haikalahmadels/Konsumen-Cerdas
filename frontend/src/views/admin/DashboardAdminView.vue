<script setup>
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowRight } from 'lucide-vue-next'
import { Bar } from 'vue-chartjs'
import { BarElement, CategoryScale, Chart as ChartJS, Legend, LinearScale, Tooltip } from 'chart.js'
import { getAdminStats } from '@/api/stats'
import BarList from '@/components/BarList.vue'
import BaseButton from '@/components/BaseButton.vue'
import ChartPanel from '@/components/ChartPanel.vue'
import DateRangeFilter from '@/components/DateRangeFilter.vue'
import Skeleton from '@/components/Skeleton.vue'
import StatCard from '@/components/StatCard.vue'
import { useRangeQuery } from '@/composables/useRangeQuery'
import { useTheme } from '@/composables/useTheme'
import { chartTheme } from '@/design/chartTheme'

ChartJS.register(BarElement, CategoryScale, LinearScale, Tooltip, Legend)

const COMPETENCY = { toko_berisiko: 'Toko berisiko', ulasan_palsu: 'Ulasan palsu', hak_konsumen: 'Hak konsumen', langkah_komplain: 'Langkah komplain' }
const GAIN = { tinggi: 'Tinggi (≥ 0,7)', sedang: 'Sedang (0,3–0,7)', rendah: 'Rendah (< 0,3)' }

const range = useRangeQuery()
const { isDark } = useTheme()
const stats = ref(null)
const error = ref('')
const retryable = ref(true) // a 422 means the range itself is invalid: retrying the same one cannot help
let requestId = 0

async function load() {
  const id = ++requestId
  error.value = ''
  try {
    const data = await getAdminStats({ from: range.value.from, to: range.value.to })
    if (id === requestId) stats.value = data
  } catch (err) {
    if (id !== requestId) return
    error.value = err?.message ?? 'Statistik gagal dimuat.'
    retryable.value = err?.status !== 422
  }
}
watch(range, load, { immediate: true })

const num = (n, dp = 1) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: dp }).format(n)
const theme = computed(() => chartTheme(isDark.value))
const ev = computed(() => stats.value?.evaluation)

const funnel = computed(() => {
  const p = ev.value.participants
  return [['Terdaftar', p.registered], ['Pre-test', p.pretest_done], ['Post-test', p.posttest_done], ['SUS', p.sus_done]]
})

// Same bands as TestScoringService::nGainCategory (Hake) and the SUS benchmark of 68.
const gainCategory = (g) => (g >= 0.7 ? 'tinggi' : g >= 0.3 ? 'sedang' : 'rendah')
const gainText = computed(() => (ev.value.avg_n_gain == null ? null : `${num(ev.value.avg_n_gain, 2)} · ${gainCategory(ev.value.avg_n_gain)}`))
const susText = computed(() => (ev.value.avg_sus == null ? null : `${num(ev.value.avg_sus)} · ${ev.value.avg_sus >= 68 ? 'di atas' : 'di bawah'} rata-rata (68)`))

const comps = computed(() => ev.value.by_competency.map((c) => ({ ...c, label: COMPETENCY[c.competency] ?? c.competency })))
const hasScores = computed(() => comps.value.some((c) => c.avg_pre != null || c.avg_post != null))
const compData = computed(() => {
  const [c1, c2] = theme.value.series
  const set = (label, key, color) => ({ label, data: comps.value.map((c) => c[key]), backgroundColor: color, borderRadius: 4, maxBarThickness: 24 })
  return { labels: comps.value.map((c) => c.label), datasets: [set('Pre-test', 'avg_pre', c1), set('Post-test', 'avg_post', c2)] }
})
const compOptions = computed(() => {
  const t = theme.value
  const tick = { color: t.label, font: t.font }
  return {
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
      legend: { labels: { ...tick, usePointStyle: true } },
      tooltip: { backgroundColor: t.tooltip.bg, titleColor: t.tooltip.text, bodyColor: t.tooltip.text, borderColor: t.grid, borderWidth: 1, titleFont: t.font, bodyFont: t.font },
    },
    scales: { x: { grid: { display: false }, ticks: tick }, y: { min: 0, max: 100, grid: { color: t.grid }, ticks: tick } },
    animation: { duration: 400 },
  }
})

const gains = computed(() => ev.value.n_gain_distribution.map((g) => ({ label: GAIN[g.category], value: g.count, display: `${g.count} peserta` })))
const gainTotal = computed(() => gains.value.reduce((s, g) => s + g.value, 0))
const cell = (v) => (v == null ? '–' : num(v))

const sim = computed(() => stats.value?.simulation ?? null) // null until F5's tables exist
const simFlags = computed(() => (sim.value?.most_missed_red_flags ?? []).map((f) => ({ label: f.label, value: f.missed, display: `${f.missed} kali` })))
</script>

<template>
  <div class="flex flex-col gap-4">
    <div class="flex flex-col gap-2">
      <h1 class="text-2xl font-extrabold">Dashboard evaluasi</h1>
      <p class="text-text-muted">Peserta (tanpa akun admin) yang mengerjakan tes dalam rentang waktu ini. Skor pre-test dan post-test mereka dihitung lengkap, jadi keduanya membandingkan orang yang sama.</p>
    </div>

    <RouterLink
      v-if="stats?.moderation"
      to="/admin/laporan"
      class="flex items-center justify-between gap-3 rounded-lg bg-surface p-4 shadow-card hover:underline dark:border dark:border-border"
    >
      <span class="font-semibold">{{ stats.moderation.pending_reports }} laporan menunggu moderasi</span>
      <ArrowRight :size="18" aria-hidden="true" />
    </RouterLink>

    <DateRangeFilter v-model="range" :show-real-only="false" />

    <div v-if="error" role="alert" class="flex flex-col items-start gap-3 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
      <p class="font-semibold text-error">{{ error }}</p>
      <BaseButton v-if="retryable" variant="secondary" @click="load">Coba lagi</BaseButton>
    </div>

    <template v-else-if="!stats">
      <div class="grid grid-cols-2 gap-4 lg:grid-cols-4"><Skeleton v-for="n in 4" :key="n" shape="card" /></div>
      <Skeleton shape="chart" />
    </template>

    <template v-else>
      <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <StatCard v-for="[label, value] in funnel" :key="label" :label="label" :value="value" />
      </div>

      <div class="grid gap-4 md:grid-cols-2">
        <div class="rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
          <p class="text-sm font-semibold text-text-muted">Rata-rata N-gain</p>
          <p class="mt-1 text-2xl font-extrabold">{{ gainText ?? 'Belum ada data' }}</p>
        </div>
        <div class="rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
          <p class="text-sm font-semibold text-text-muted">Rata-rata skor SUS</p>
          <p class="mt-1 text-2xl font-extrabold">{{ susText ?? 'Belum ada data' }}</p>
        </div>
      </div>

      <div class="grid gap-4 lg:grid-cols-12">
        <ChartPanel
          class="lg:col-span-8"
          title="Rata-rata pre-test vs post-test"
          :summary="comps.map((c) => `${c.label}: pre ${cell(c.avg_pre)}, post ${cell(c.avg_post)}`).join('; ')"
          :columns="['Kompetensi', 'Pre-test', 'Post-test']"
          :rows="comps.map((c) => [c.label, cell(c.avg_pre), cell(c.avg_post)])"
          :empty="!hasScores"
        >
          <p class="text-sm text-text-muted">
            Skor 0–100 per kompetensi. Rata-rata keseluruhan: pre {{ cell(ev.avg_pretest) }}, post {{ cell(ev.avg_posttest) }}.
          </p>
          <div class="h-72"><Bar :key="String(isDark)" :data="compData" :options="compOptions" /></div>
        </ChartPanel>

        <ChartPanel
          class="lg:col-span-4"
          title="Sebaran N-gain"
          :summary="gains.map((g) => `${g.label} ${g.value} peserta`).join(', ')"
          :columns="['Kategori', 'Peserta']"
          :rows="gains.map((g) => [g.label, g.value])"
          :empty="gainTotal === 0"
        >
          <BarList :items="gains" :max="gainTotal" :color="theme.single" />
        </ChartPanel>

        <ChartPanel
          v-if="sim"
          class="lg:col-span-12"
          title="Simulasi ulasan"
          :summary="`${sim.sessions_finished} sesi selesai, akurasi rata-rata ${cell(sim.avg_accuracy)}%. ` + simFlags.map((f) => `${f.label} terlewat ${f.value} kali`).join(', ')"
          :columns="['Tanda bahaya', 'Terlewat']"
          :rows="simFlags.map((f) => [f.label, f.value])"
          :empty="sim.sessions_finished === 0"
        >
          <p class="text-sm text-text-muted">
            {{ sim.sessions_finished }} sesi selesai · akurasi rata-rata {{ cell(sim.avg_accuracy) }}%. Tanda bahaya yang paling sering terlewat peserta:
          </p>
          <BarList :items="simFlags" :color="theme.single" />
        </ChartPanel>
      </div>
    </template>
  </div>
</template>
