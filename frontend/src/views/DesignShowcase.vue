<script setup>
import { computed, ref } from 'vue'
import { Bar } from 'vue-chartjs'
import { BarElement, CategoryScale, Chart as ChartJS, LinearScale, Tooltip } from 'chart.js'
import { light } from '@/design/tokens'
import { chartTheme } from '@/design/chartTheme'
import { useTheme } from '@/composables/useTheme'
import { useToast } from '@/composables/useToast'
import BaseButton from '@/components/BaseButton.vue'
import BaseCard from '@/components/BaseCard.vue'
import RiskBadge from '@/components/RiskBadge.vue'
import RiskGauge from '@/components/RiskGauge.vue'
import ReasonItem from '@/components/ReasonItem.vue'
import OptionGroup from '@/components/OptionGroup.vue'
import StepProgress from '@/components/StepProgress.vue'
import ModuleCard from '@/components/ModuleCard.vue'
import StatCard from '@/components/StatCard.vue'
import Skeleton from '@/components/Skeleton.vue'
import EmptyState from '@/components/EmptyState.vue'
import KikoMascot from '@/components/KikoMascot.vue'
import Disclaimer from '@/components/Disclaimer.vue'
import SeedDataBadge from '@/components/SeedDataBadge.vue'
import ThemeToggle from '@/components/ThemeToggle.vue'
import RiskResultDemo from './demo/RiskResultDemo.vue'

ChartJS.register(BarElement, CategoryScale, LinearScale, Tooltip)

const { isDark } = useTheme()
const { show } = useToast()
const tokenNames = Object.keys(light)
const type = [
  ['display', 'text-[28px] leading-[34px] lg:text-[40px] lg:leading-[48px] font-extrabold'],
  ['h1', 'text-2xl lg:text-[32px] lg:leading-10 font-extrabold'],
  ['h2', 'text-xl lg:text-2xl font-bold'],
  ['h3', 'text-[17px] lg:text-lg font-bold'],
  ['body', 'text-[15px] lg:text-base'],
  ['small', 'text-[13px] lg:text-sm'],
  ['caption', 'text-xs font-semibold'],
]
const moods = ['greet', 'happy', 'thinking', 'caution', 'ready', 'proud', 'encourage', 'confused']
const answer = ref(null)
const step = ref(2)

const dist = [
  { level: 'Rendah', key: 'rendah', count: 71 },
  { level: 'Sedang', key: 'sedang', count: 53 },
  { level: 'Tinggi', key: 'tinggi', count: 60 },
]
const chartData = computed(() => {
  const t = chartTheme(isDark.value)
  return {
    labels: dist.map((d) => d.level),
    // single series = one hue (dataviz); risk identity comes from the labels, not colour
    datasets: [{ label: 'Penilaian', data: dist.map((d) => d.count), backgroundColor: t.single, borderRadius: 4, maxBarThickness: 32 }],
  }
})
const chartOptions = computed(() => {
  const t = chartTheme(isDark.value)
  // one series: no legend box (the panel title names it); recessive grid
  return {
    indexAxis: 'y',
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: t.grid }, ticks: { color: t.label, font: t.font } },
      y: { grid: { display: false }, ticks: { color: t.label, font: t.font } },
    },
    animation: { duration: 400 },
  }
})
</script>

<template>
  <div class="flex flex-col gap-12">
    <header class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Design System · Teduh</h1>
        <p class="text-text-muted">Semua komponen KonsumenCerdas. Halaman ini hanya ada saat development.</p>
      </div>
      <ThemeToggle />
    </header>

    <section v-reveal aria-labelledby="s-warna">
      <h2 id="s-warna" class="mb-3 text-xl font-bold">Warna</h2>
      <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <li v-for="name in tokenNames" :key="name" class="text-xs">
          <span class="block h-12 rounded-sm border border-border" :style="{ background: `var(--${name})` }" />
          <code class="mt-1 block break-all">--{{ name }}</code>
        </li>
      </ul>
    </section>

    <section v-reveal aria-labelledby="s-tipo">
      <h2 id="s-tipo" class="mb-3 text-xl font-bold">Tipografi</h2>
      <p v-for="[name, cls] in type" :key="name" :class="cls">{{ name }} · Cek toko sebelum bayar</p>
    </section>

    <section v-reveal aria-labelledby="s-tombol">
      <h2 id="s-tombol" class="mb-3 text-xl font-bold">Tombol & kartu</h2>
      <div class="flex flex-wrap gap-3">
        <BaseButton>Primary</BaseButton>
        <BaseButton variant="secondary">Secondary</BaseButton>
        <BaseButton variant="ghost">Ghost</BaseButton>
        <BaseButton size="lg">Large</BaseButton>
        <BaseButton loading>Loading</BaseButton>
        <BaseButton disabled>Disabled</BaseButton>
      </div>
      <div class="mt-4 grid gap-3 md:grid-cols-3">
        <BaseCard>Default card</BaseCard>
        <BaseCard variant="muted">Muted card</BaseCard>
        <BaseCard variant="interactive">Interactive card</BaseCard>
      </div>
    </section>

    <section v-reveal aria-labelledby="s-risk">
      <h2 id="s-risk" class="mb-3 text-xl font-bold">Risiko</h2>
      <div class="flex flex-wrap gap-2"><RiskBadge level="rendah" /><RiskBadge level="sedang" /><RiskBadge level="tinggi" /></div>
      <div class="mt-4 grid gap-6 sm:grid-cols-3">
        <RiskGauge :score="15" level="rendah" />
        <RiskGauge :score="45" level="sedang" />
        <RiskGauge :score="35" level="tinggi" />
      </div>
      <div class="mt-4 grid gap-2 md:grid-cols-2">
        <ReasonItem variant="warning" title="Transfer ke rekening pribadi" text="Tidak dilindungi sistem platform." />
        <ReasonItem variant="positive" title="Toko aktif lebih dari 2 tahun" />
      </div>
      <div class="mt-3"><Disclaimer /></div>
    </section>

    <section v-reveal aria-labelledby="s-form">
      <h2 id="s-form" class="mb-3 text-xl font-bold">Form</h2>
      <div class="grid gap-6 md:grid-cols-2">
        <OptionGroup
          v-model="answer"
          name="demo-I1"
          label="Sudah berapa lama toko ini aktif?"
          :options="[
            { value: 1, label: '2 tahun atau lebih' },
            { value: 2, label: '1–2 tahun' },
            { value: 3, label: '3–12 bulan' },
            { value: 4, label: 'Kurang dari 3 bulan' },
          ]"
        />
        <div class="flex flex-col gap-3">
          <StepProgress :current="step" :total="4" />
          <div class="flex gap-2">
            <BaseButton variant="secondary" :disabled="step === 1" @click="step--">Sebelumnya</BaseButton>
            <BaseButton :disabled="step === 4" @click="step++">Berikutnya</BaseButton>
          </div>
        </div>
      </div>
    </section>

    <section v-reveal aria-labelledby="s-konten">
      <h2 id="s-konten" class="mb-3 text-xl font-bold">Konten & statistik</h2>
      <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
        <ModuleCard title="9 Hak Dasar Konsumen" category="hak_konsumen" summary="Kenali hak kamu menurut UU Perlindungan Konsumen." :reading-minutes="4" completed to="/edukasi/hak-konsumen-dasar" />
        <ModuleCard title="Cara Mengenali Ulasan Palsu" category="ulasan_palsu" summary="Pola ulasan yang perlu dicurigai." :reading-minutes="5" to="/edukasi/ulasan-palsu" />
        <StatCard label="Total penilaian" :value="184" />
      </div>
      <div class="mt-3"><SeedDataBadge /></div>
    </section>

    <section v-reveal aria-labelledby="s-feedback">
      <h2 id="s-feedback" class="mb-3 text-xl font-bold">Feedback</h2>
      <div class="flex flex-wrap gap-2">
        <BaseButton variant="secondary" @click="show({ type: 'success', message: 'Draf surat tersimpan.' })">Toast sukses</BaseButton>
        <BaseButton variant="secondary" @click="show({ type: 'info', message: 'Laporan akan ditinjau admin.' })">Toast info</BaseButton>
        <BaseButton variant="secondary" @click="show({ type: 'error', message: 'Koneksi terputus. Coba lagi dalam beberapa detik.' })">Toast error</BaseButton>
      </div>
      <div class="mt-4 grid gap-3 md:grid-cols-3">
        <Skeleton shape="line" />
        <Skeleton shape="card" />
        <Skeleton shape="chart" />
      </div>
      <EmptyState mood="confused" title="Belum ada riwayat" description="Coba cek toko pertama kamu." action-label="Cek toko" action-to="/cek-toko" />
    </section>

    <section v-reveal aria-labelledby="s-kiko">
      <h2 id="s-kiko" class="mb-3 text-xl font-bold">Kiko</h2>
      <ul class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <li v-for="m in moods" :key="m" class="flex flex-col items-center gap-1 rounded-lg bg-surface p-4 text-sm">
          <KikoMascot :mood="m" :size="84" /><code>{{ m }}</code>
        </li>
      </ul>
    </section>

    <section v-reveal aria-labelledby="s-chart">
      <h2 id="s-chart" class="mb-3 text-xl font-bold">Grafik</h2>
      <div class="mx-auto max-w-xs">
        <Bar :key="isDark" :data="chartData" :options="chartOptions" aria-hidden="true" />
      </div>
      <table class="sr-only">
        <caption>Distribusi tingkat risiko</caption>
        <tr v-for="d in dist" :key="d.key"><th scope="row">{{ d.level }}</th><td>{{ d.count }}</td></tr>
      </table>
    </section>

    <section aria-labelledby="s-hasil">
      <h2 id="s-hasil" class="mb-3 text-xl font-bold">Contoh: hasil Cek Toko</h2>
      <RiskResultDemo />
    </section>
  </div>
</template>
